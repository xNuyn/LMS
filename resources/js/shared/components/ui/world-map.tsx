import DottedMap from 'dotted-map';
import { motion } from 'motion/react';
import { useId, useMemo, useRef } from 'react';
import { useAppearance } from '@/shared/hooks/use-appearance';
import { cn } from '@/shared/lib/utils';

type MapPoint = {
    lat: number;
    lng: number;
    label?: string;
    labelOffset?: {
        x: number;
        y: number;
    };
};

export type MapConnection = {
    start: MapPoint;
    end: MapPoint;
};

type WorldMapProps = {
    connections?: MapConnection[];
    lineColor?: string;
    className?: string;
};

const projectPoint = (lat: number, lng: number) => {
    const x = (lng + 180) * (800 / 360);
    const y = (90 - lat) * (400 / 180);

    return { x, y };
};

const createCurvedPath = (
    start: { x: number; y: number },
    end: { x: number; y: number },
) => {
    const midX = (start.x + end.x) / 2;
    const distance = Math.hypot(end.x - start.x, end.y - start.y);
    const midY = Math.min(start.y, end.y) - Math.max(distance * 0.08, 18);

    return `M ${start.x} ${start.y} Q ${midX} ${midY} ${end.x} ${end.y}`;
};

const pointKey = (point: MapPoint): string =>
    `${point.label ?? ''}-${point.lat}-${point.lng}`;

export default function WorldMap({
    connections = [],
    lineColor = '#0891b2',
    className,
}: WorldMapProps) {
    const svgRef = useRef<SVGSVGElement>(null);
    const gradientId = `world-map-gradient-${useId().replace(/:/g, '')}`;
    const { resolvedAppearance } = useAppearance();
    const isDark = resolvedAppearance === 'dark';

    const svgMap = useMemo(() => {
        const map = new DottedMap({ height: 100, grid: 'diagonal' });

        return map.getSVG({
            radius: 0.22,
            color: isDark ? '#ffffff38' : '#0f172a30',
            shape: 'circle',
            backgroundColor: 'transparent',
        });
    }, [isDark]);

    const points = useMemo(() => {
        const uniquePoints = new Map<string, MapPoint>();

        connections.forEach((connection) => {
            uniquePoints.set(pointKey(connection.start), connection.start);
            uniquePoints.set(pointKey(connection.end), connection.end);
        });

        return [...uniquePoints.values()];
    }, [connections]);

    return (
        <div
            className={cn(
                'relative h-full min-h-[320px] w-full overflow-hidden rounded-lg',
                className,
            )}
        >
            <div className="absolute top-1/2 left-1/2 aspect-[2/1] w-[max(100vw,calc(100vh*2))] -translate-x-[76%] -translate-y-1/2 xl:-translate-x-1/2">
                <img
                    src={`data:image/svg+xml;utf8,${encodeURIComponent(svgMap)}`}
                    className="pointer-events-none absolute inset-0 h-full w-full [mask-image:linear-gradient(to_bottom,transparent,white_6%,white_94%,transparent)] select-none"
                    alt=""
                    draggable={false}
                />

                <svg
                    ref={svgRef}
                    viewBox="0 0 800 400"
                    className="pointer-events-none absolute inset-0 h-full w-full select-none"
                    aria-hidden="true"
                >
                    {connections.map((connection, index) => {
                        const startPoint = projectPoint(
                            connection.start.lat,
                            connection.start.lng,
                        );
                        const endPoint = projectPoint(
                            connection.end.lat,
                            connection.end.lng,
                        );

                        return (
                            <motion.path
                                key={`${pointKey(connection.start)}-${pointKey(connection.end)}`}
                                d={createCurvedPath(startPoint, endPoint)}
                                fill="none"
                                stroke={`url(#${gradientId})`}
                                strokeWidth="1.4"
                                initial={{ pathLength: 0 }}
                                animate={{ pathLength: 1 }}
                                transition={{
                                    duration: 1.2,
                                    delay: 0.25 * index,
                                    ease: 'easeOut',
                                }}
                            />
                        );
                    })}

                    <defs>
                        <linearGradient
                            id={gradientId}
                            x1="0%"
                            y1="0%"
                            x2="100%"
                            y2="0%"
                        >
                            <stop
                                offset="0%"
                                stopColor={lineColor}
                                stopOpacity="0"
                            />
                            <stop
                                offset="8%"
                                stopColor={lineColor}
                                stopOpacity="1"
                            />
                            <stop
                                offset="92%"
                                stopColor={lineColor}
                                stopOpacity="1"
                            />
                            <stop
                                offset="100%"
                                stopColor={lineColor}
                                stopOpacity="0"
                            />
                        </linearGradient>
                    </defs>

                    {points.map((point) => {
                        const projectedPoint = projectPoint(
                            point.lat,
                            point.lng,
                        );

                        return (
                            <g key={pointKey(point)}>
                                <circle
                                    cx={projectedPoint.x}
                                    cy={projectedPoint.y}
                                    r="2.4"
                                    fill={lineColor}
                                />
                                <circle
                                    cx={projectedPoint.x}
                                    cy={projectedPoint.y}
                                    r="2.4"
                                    fill={lineColor}
                                    opacity="0.45"
                                >
                                    <animate
                                        attributeName="r"
                                        from="2.4"
                                        to="9"
                                        dur="1.5s"
                                        repeatCount="indefinite"
                                    />
                                    <animate
                                        attributeName="opacity"
                                        from="0.45"
                                        to="0"
                                        dur="1.5s"
                                        repeatCount="indefinite"
                                    />
                                </circle>
                            </g>
                        );
                    })}
                </svg>

                {points.map((point) => {
                    if (!point.label) {
                        return null;
                    }

                    const projectedPoint = projectPoint(point.lat, point.lng);

                    return (
                        <span
                            key={`${pointKey(point)}-label`}
                            className="pointer-events-none absolute z-10 rounded-md border border-border/70 bg-background/85 px-2 py-1 text-[11px] font-medium whitespace-nowrap text-foreground shadow-sm backdrop-blur md:text-xs"
                            style={{
                                left: `calc(${(projectedPoint.x / 800) * 100}% + ${point.labelOffset?.x ?? 0}px)`,
                                top: `calc(${(projectedPoint.y / 400) * 100}% + ${point.labelOffset?.y ?? -20}px)`,
                                transform: 'translate(-50%, -50%)',
                            }}
                        >
                            {point.label}
                        </span>
                    );
                })}
            </div>
        </div>
    );
}
