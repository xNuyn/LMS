#!/usr/bin/env node
import { existsSync, mkdirSync, readFileSync, readdirSync, statSync, writeFileSync } from 'node:fs';
import { execSync } from 'node:child_process';
import { dirname, extname, join, normalize, relative, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';

const projectRoot = process.cwd();
const pluginRoot = '/Users/tuanlm/.codex/understand-anything/understand-anything-plugin';
const core = await import(pathToFileURL(join(pluginRoot, 'packages/core/dist/index.js')).href);

const {
  TreeSitterPlugin,
  PluginRegistry,
  builtinLanguageConfigs,
  registerAllParsers,
  createIgnoreFilter,
  detectLayers,
  generateHeuristicTour,
  validateGraph,
  autoFixGraph,
  sanitizeGraph,
} = core;

const outputDir = join(projectRoot, '.understand-anything');
const intermediateDir = join(outputDir, 'intermediate');
mkdirSync(intermediateDir, { recursive: true });

const gitHash = readCommandOutput('git rev-parse HEAD') ?? 'unknown';
const packageJson = readJson('package.json');
const composerJson = readJson('composer.json');
const readme = existsSync(join(projectRoot, 'README.md'))
  ? readFileSync(join(projectRoot, 'README.md'), 'utf8')
  : '';
const readmeTitle = readme.match(/^#\s+(.+)$/m)?.[1]?.trim();
const readmeDescription = readme
  .replace(/^#\s+.+$/m, '')
  .split(/\n\s*\n/)
  .map((part) => part.replace(/\s+/g, ' ').trim())
  .find(Boolean);

const projectName =
  readmeTitle ??
  packageJson?.name ??
  composerJson?.name ??
  projectRoot.split('/').filter(Boolean).at(-1) ??
  'Project';

const description =
  readmeDescription ??
  packageJson?.description ??
  composerJson?.description ??
  'Laravel learning management system';

const ignoreFilter = createIgnoreFilter(projectRoot);
const files = [];
walk(projectRoot, files);
files.sort((a, b) => a.localeCompare(b));

const tsConfigs = builtinLanguageConfigs.filter((config) => config.treeSitter);
const treeSitter = new TreeSitterPlugin(tsConfigs);
await treeSitter.init();
const registry = new PluginRegistry();
registry.register(treeSitter);
registerAllParsers(registry);

const fileSet = new Set(files);
const phpClassMap = buildPhpClassMap(files);
const nodes = [];
const edges = [];
const nodeIds = new Set();
const edgeKeys = new Set();
const languages = new Set();
const frameworks = new Set(['Laravel', 'Inertia', 'React', 'Tailwind CSS']);

for (const filePath of files) {
  const content = readFileSync(join(projectRoot, filePath), 'utf8');
  const lineCount = content.split('\n').length;
  const language = detectLanguage(filePath);
  const fileCategory = detectFileCategory(filePath);

  if (language !== 'unknown') {
    languages.add(language);
  }

  const fileNodeId = addNode({
    id: `file:${filePath}`,
    type: 'file',
    name: basename(filePath),
    filePath,
    summary: summarizeFile(filePath, fileCategory, lineCount),
    tags: tagsForFile(filePath, fileCategory, language),
    complexity: complexityForLines(lineCount),
  });

  let analysis = null;
  try {
    analysis = registry.analyzeFile(filePath, content);
  } catch {
    analysis = null;
  }

  if (analysis?.classes) {
    for (const cls of analysis.classes) {
      const classId = addNode({
        id: `class:${filePath}:${cls.name}`,
        type: 'class',
        name: cls.name,
        filePath,
        lineRange: normalizeLineRange(cls.lineRange),
        summary: `Class ${cls.name} defined in ${filePath}.`,
        tags: tagsForFile(filePath, 'code', language),
        complexity: complexityForLines((cls.lineRange?.[1] ?? lineCount) - (cls.lineRange?.[0] ?? 1) + 1),
      });
      addEdge(fileNodeId, classId, 'contains', 1);

      for (const methodName of cls.methods ?? []) {
        const functionId = addNode({
          id: `function:${filePath}:${cls.name}::${methodName}`,
          type: 'function',
          name: `${cls.name}::${methodName}`,
          filePath,
          summary: `Method ${methodName} on ${cls.name}.`,
          tags: tagsForFile(filePath, 'code', language),
          complexity: 'moderate',
        });
        addEdge(classId, functionId, 'contains', 1);
      }
    }
  }

  if (analysis?.functions) {
    for (const fn of analysis.functions) {
      const functionId = addNode({
        id: `function:${filePath}:${fn.name}`,
        type: 'function',
        name: fn.name,
        filePath,
        lineRange: normalizeLineRange(fn.lineRange),
        summary: `Function ${fn.name} defined in ${filePath}.`,
        tags: tagsForFile(filePath, 'code', language),
        complexity: complexityForLines((fn.lineRange?.[1] ?? lineCount) - (fn.lineRange?.[0] ?? 1) + 1),
      });
      addEdge(fileNodeId, functionId, 'contains', 1);
    }
  }

  for (const target of resolveImports(filePath, content, phpClassMap, fileSet)) {
    if (target !== filePath) {
      addEdge(`file:${filePath}`, `file:${target}`, 'imports', 0.7);
    }
  }
}

const graphBase = {
  version: '1.0.0',
  project: {
    name: projectName,
    languages: [...languages].sort(),
    frameworks: [...frameworks].sort(),
    description,
    analyzedAt: new Date().toISOString(),
    gitCommitHash: gitHash,
  },
  nodes,
  edges,
  layers: [],
  tour: [],
};

graphBase.layers = detectLayers(graphBase);
graphBase.tour = generateHeuristicTour(graphBase).map((step) => ({
  ...step,
  nodeIds: step.nodeIds.slice(0, 40),
}));

const fixed = autoFixGraph(sanitizeGraph(graphBase));
const finalGraph = fixed.data ?? graphBase;
const validation = validateGraph(finalGraph);

writeFileSync(join(intermediateDir, 'assembled-graph.json'), JSON.stringify(finalGraph, null, 2));
writeFileSync(join(outputDir, 'knowledge-graph.json'), JSON.stringify(finalGraph, null, 2));
writeFileSync(
  join(outputDir, 'meta.json'),
  JSON.stringify(
    {
      gitCommitHash: gitHash,
      generatedAt: finalGraph.project.analyzedAt,
      generator: 'deterministic-codex-understand-bootstrap',
      filesAnalyzed: files.length,
      valid: validation.success,
      issues: validation.success ? [] : validation.error.issues,
    },
    null,
    2,
  ),
);

console.log(JSON.stringify({
  filesAnalyzed: files.length,
  nodes: finalGraph.nodes.length,
  edges: finalGraph.edges.length,
  layers: finalGraph.layers.length,
  tourSteps: finalGraph.tour.length,
  valid: validation.success,
}, null, 2));

function walk(dir, out) {
  for (const entry of readdirSync(dir)) {
    const absolute = join(dir, entry);
    const rel = relative(projectRoot, absolute).replaceAll('\\', '/');

    if (rel === '.understand-anything/tmp/build-knowledge-graph.mjs') {
      continue;
    }

    if (ignoreFilter.isIgnored(rel) || rel.startsWith('.understand-anything/intermediate/')) {
      continue;
    }

    const stats = statSync(absolute);
    if (stats.isDirectory()) {
      walk(absolute, out);
      continue;
    }

    if (!stats.isFile() || stats.size > 750_000) {
      continue;
    }

    if (isTextProjectFile(rel)) {
      out.push(rel);
    }
  }
}

function isTextProjectFile(filePath) {
  const ext = extname(filePath).toLowerCase();
  const names = new Set([
    'Dockerfile',
    'Makefile',
    'README',
    '.env.example',
    'artisan',
    'composer.json',
    'package.json',
    'tsconfig.json',
    'vite.config.ts',
  ]);

  return names.has(basename(filePath)) || [
    '.php', '.ts', '.tsx', '.js', '.jsx', '.css', '.json', '.md', '.yml', '.yaml',
    '.toml', '.xml', '.env', '.stub', '.blade.php', '.sql', '.sh', '.mjs', '.cjs',
  ].some((allowed) => filePath.endsWith(allowed) || ext === allowed);
}

function detectLanguage(filePath) {
  if (filePath.endsWith('.blade.php')) return 'php';
  const ext = extname(filePath).toLowerCase();
  return {
    '.php': 'php',
    '.ts': 'typescript',
    '.tsx': 'typescript',
    '.js': 'javascript',
    '.jsx': 'javascript',
    '.mjs': 'javascript',
    '.cjs': 'javascript',
    '.css': 'css',
    '.json': 'json',
    '.md': 'markdown',
    '.yml': 'yaml',
    '.yaml': 'yaml',
    '.toml': 'toml',
    '.xml': 'xml',
    '.sql': 'sql',
    '.sh': 'shell',
  }[ext] ?? 'unknown';
}

function detectFileCategory(filePath) {
  if (/^tests\//.test(filePath)) return 'test';
  if (/^(config|bootstrap|routes)\//.test(filePath) || /(^|\/)(package|composer|tsconfig|vite\.config)/.test(filePath)) return 'config';
  if (/^(database\/migrations|database\/seeders|database\/factories)\//.test(filePath)) return 'data';
  if (/^resources\/js\//.test(filePath) || filePath.endsWith('.blade.php')) return 'ui';
  if (filePath.endsWith('.md')) return 'docs';
  if (filePath.endsWith('.sh') || basename(filePath) === 'artisan') return 'script';
  return 'code';
}

function summarizeFile(filePath, category, lineCount) {
  if (filePath.includes('/Http/Controllers/')) return 'Laravel controller handling HTTP requests for this LMS feature.';
  if (filePath.includes('/Services/')) return 'Service class containing application/business workflow logic.';
  if (filePath.includes('/Models/')) return 'Eloquent model representing LMS domain data.';
  if (filePath.includes('/Http/Requests/')) return 'Laravel form request for authorization and validation.';
  if (filePath.startsWith('resources/js/')) return 'Inertia React frontend source for the LMS application.';
  if (filePath.startsWith('database/migrations/')) return 'Database migration defining persistence schema.';
  if (filePath.startsWith('tests/')) return 'Pest test coverage for application behavior.';
  return `${category} file with ${lineCount} lines.`;
}

function tagsForFile(filePath, category, language) {
  const tags = [category, language].filter(Boolean);
  if (filePath.includes('/lms/') || filePath.startsWith('modules/lms')) tags.push('lms');
  if (filePath.includes('/Http/Controllers/')) tags.push('controller');
  if (filePath.includes('/Services/')) tags.push('service');
  if (filePath.includes('/Models/')) tags.push('model');
  if (filePath.startsWith('resources/js/')) tags.push('frontend', 'inertia');
  if (filePath.startsWith('tests/')) tags.push('test', 'pest');
  return [...new Set(tags)];
}

function complexityForLines(lines) {
  if (lines > 500) return 'complex';
  if (lines > 150) return 'moderate';
  return 'simple';
}

function normalizeLineRange(lineRange) {
  return Array.isArray(lineRange) && lineRange.length === 2 ? [lineRange[0], lineRange[1]] : undefined;
}

function addNode(node) {
  if (nodeIds.has(node.id)) {
    return node.id;
  }

  nodeIds.add(node.id);
  nodes.push(node);
  return node.id;
}

function addEdge(source, target, type, weight) {
  const key = `${source}|${target}|${type}`;
  if (edgeKeys.has(key)) {
    return;
  }

  edgeKeys.add(key);
  edges.push({ source, target, type, direction: 'forward', weight });
}

function buildPhpClassMap(filePaths) {
  const map = new Map();

  for (const filePath of filePaths.filter((path) => path.endsWith('.php'))) {
    const content = readFileSync(join(projectRoot, filePath), 'utf8');
    const namespace = content.match(/namespace\s+([^;]+);/)?.[1]?.trim();
    const classNames = [...content.matchAll(/\b(class|interface|trait|enum)\s+([A-Za-z_][A-Za-z0-9_]*)/g)];

    for (const match of classNames) {
      const fqcn = namespace ? `${namespace}\\${match[2]}` : match[2];
      map.set(fqcn, filePath);
    }
  }

  return map;
}

function resolveImports(filePath, content, phpClassMap, fileSet) {
  const targets = new Set();

  if (filePath.endsWith('.php')) {
    for (const match of content.matchAll(/^use\s+([^;]+);/gm)) {
      const imported = match[1].replace(/\s+as\s+.+$/i, '').trim();
      const target = phpClassMap.get(imported);
      if (target) targets.add(target);
    }
  }

  if (/\.(tsx?|jsx?|mjs|cjs)$/.test(filePath)) {
    const importRegex = /(?:import|export)\s+(?:[^'"]*?\s+from\s+)?['"]([^'"]+)['"]|import\(['"]([^'"]+)['"]\)/g;
    for (const match of content.matchAll(importRegex)) {
      const specifier = match[1] ?? match[2];
      const target = resolveJsImport(filePath, specifier, fileSet);
      if (target) targets.add(target);
    }
  }

  return [...targets];
}

function resolveJsImport(fromFile, specifier, fileSet) {
  if (!specifier || (!specifier.startsWith('.') && !specifier.startsWith('@/'))) {
    return null;
  }

  const base = specifier.startsWith('@/')
    ? join('resources/js', specifier.slice(2))
    : normalize(join(dirname(fromFile), specifier)).replaceAll('\\', '/');

  const candidates = [
    base,
    `${base}.ts`,
    `${base}.tsx`,
    `${base}.js`,
    `${base}.jsx`,
    join(base, 'index.ts').replaceAll('\\', '/'),
    join(base, 'index.tsx').replaceAll('\\', '/'),
    join(base, 'index.js').replaceAll('\\', '/'),
    join(base, 'index.jsx').replaceAll('\\', '/'),
  ];

  return candidates.find((candidate) => fileSet.has(candidate)) ?? null;
}

function readJson(filePath) {
  const absolute = join(projectRoot, filePath);
  if (!existsSync(absolute)) {
    return null;
  }

  try {
    return JSON.parse(readFileSync(absolute, 'utf8'));
  } catch {
    return null;
  }
}

function readCommandOutput(command) {
  try {
    return execSync(command, { cwd: projectRoot, encoding: 'utf8' }).trim();
  } catch {
    return null;
  }
}

function basename(filePath) {
  return filePath.split('/').at(-1) ?? filePath;
}
