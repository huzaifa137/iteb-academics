<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Change your password</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            align-items: center;
            background: #f3f7f4;
            color: #1f2937;
            display: flex;
            font-family: Arial, sans-serif;
            justify-content: center;
            margin: 0;
            min-height: 100vh;
            padding: 24px;
        }

        .password-card {
            background: #fff;
            border-top: 6px solid #166534;
            border-radius: 10px;
            box-shadow: 0 12px 32px rgba(20, 83, 45, 0.12);
            max-width: 460px;
            padding: 32px;
            width: 100%;
        }

        h1 {
            color: #14532d;
            font-size: 1.6rem;
            margin: 0 0 10px;
        }

        p {
            line-height: 1.5;
        }

        label {
            display: block;
            font-weight: 600;
            margin: 18px 0 7px;
        }

        input {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 1rem;
            padding: 12px;
            width: 100%;
        }

        .password-input-wrap {
            position: relative;
        }

        .password-input-wrap input {
            padding-right: 46px;
        }

        .password-visibility-toggle {
            align-items: center;
            background: transparent;
            border: 0;
            color: #526373;
            cursor: pointer;
            display: flex;
            justify-content: center;
            padding: 8px;
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
        }

        .password-visibility-toggle svg {
            height: 20px;
            width: 20px;
        }

        .password-visibility-toggle .eye-closed,
        .password-visibility-toggle[aria-pressed="true"] .eye-open {
            display: none;
        }

        .password-visibility-toggle[aria-pressed="true"] .eye-closed {
            display: block;
        }

        button {
            background: #166534;
            border: 0;
            border-radius: 6px;
            color: #fff;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            margin-top: 22px;
            padding: 12px 16px;
            width: 100%;
        }

        .error {
            color: #b91c1c;
            font-size: 0.9rem;
            margin-top: 6px;
        }

        .requirements {
            color: #4b5563;
            font-size: 0.9rem;
        }
    </style>
</head>

<body>
    <main class="password-card">
        <h1>Change your password</h1>
        <p>Your administrator provided a temporary password. Set a new password before continuing.</p>

        <form method="POST" action="{{ route('users.first-login-password.store') }}">
            @csrf

            <label for="password">New password</label>
            <div class="password-input-wrap">
                <input id="password" name="password" type="password" autocomplete="new-password" required>
                <button type="button" class="password-visibility-toggle" aria-label="Show password"
                    aria-controls="password" aria-pressed="false">
                    <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8" />
                        <path d="M9.9 5.2A10.7 10.7 0 0112 5c6.4 0 10 7 10 7a15.7 15.7 0 01-4 4.7M6.2 6.2C3.5 8.1 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6" />
                    </svg>
                </button>
            </div>
            @error('password')
                <div class="error">{{ $message }}</div>
            @enderror

            <label for="password_confirmation">Confirm new password</label>
            <div class="password-input-wrap">
                <input id="password_confirmation" name="password_confirmation" type="password"
                    autocomplete="new-password" required>
                <button type="button" class="password-visibility-toggle" aria-label="Show password"
                    aria-controls="password_confirmation" aria-pressed="false">
                    <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8" />
                        <path d="M9.9 5.2A10.7 10.7 0 0112 5c6.4 0 10 7 10 7a15.7 15.7 0 01-4 4.7M6.2 6.2C3.5 8.1 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6" />
                    </svg>
                </button>
            </div>
            @error('password_confirmation')
                <div class="error">{{ $message }}</div>
            @enderror

            <p class="requirements">
                Use at least 6 characters, including uppercase and lowercase letters, a number, and a special character.
            </p>

            <button type="submit">Save new password</button>
        </form>

        <p><a href="{{ route('student-logout') }}">Sign out</a></p>
    </main>
    <script>
        document.querySelectorAll('.password-visibility-toggle').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.getAttribute('aria-controls'));
                const showPassword = input.type === 'password';

                input.type = showPassword ? 'text' : 'password';
                button.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
                button.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
            });
        });
    </script>
</body>

</html>
