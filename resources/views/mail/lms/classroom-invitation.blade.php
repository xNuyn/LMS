<x-mail::message>
# {{ __('lms::invitations/mail.title') }}

{{ __('lms::invitations/mail.intro', ['classroom' => $classroomName]) }}

{{ __('lms::invitations/mail.details.classroom') }}: {{ $classroomName }} ({{ $classroomCode }})  
{{ __('lms::invitations/mail.details.position') }}: {{ $position }}  
{{ __('lms::invitations/mail.details.expires_at') }}: {{ $expiresAt }}

<x-mail::button :url="$invitationUrl">
{{ __('lms::invitations/mail.action') }}
</x-mail::button>

{{ __('lms::invitations/mail.outro') }}

{{ config('app.name') }}
</x-mail::message>
