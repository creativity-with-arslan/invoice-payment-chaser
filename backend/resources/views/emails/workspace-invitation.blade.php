
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Workspace Invitation</title>
</head>
<body>
    <h2>You're invited!</h2>

    <p>Hello,</p>

    <p>
        {{ $inviterName }} has invited you to join
        <strong>{{ $workspaceName }}</strong>.
    </p>

    <p>Your assigned workspace role will be:
        <strong>{{ $role }}</strong>.
    </p>

    <p>
        <a href="{{ $invitationUrl }}">
            Accept Invitation
        </a>
    </p>

    <p>
        This invitation expires on
        {{ $expiresAt->format('d M Y, h:i A') }}.
    </p>

    <p>If you were not expecting this invitation, you can ignore this email.</p>
</body>
</html>
