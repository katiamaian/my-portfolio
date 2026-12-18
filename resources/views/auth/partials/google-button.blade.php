@php
    $firebaseEnabled = \App\Support\FirebaseIdTokenVerifier::isConfigured();
    $firebaseClientConfig = [
        'apiKey' => config('services.firebase.api_key'),
        'authDomain' => config('services.firebase.auth_domain'),
        'projectId' => config('services.firebase.project_id'),
        'appId' => config('services.firebase.app_id'),
    ];
    $firebaseEndpoint = route('firebase.auth');
    $csrfToken = csrf_token();
@endphp

<div class="auth-divider"><span>or</span></div>

@if ($firebaseEnabled)
    <p class="auth-error" data-firebase-error role="alert" hidden></p>
    <button class="google-signin-btn" type="button" data-firebase-google-btn>
        <svg class="google-signin-icon" viewBox="0 0 48 48" aria-hidden="true">
            <path fill="#4285F4" d="M43.611 20.083H42V20H24v8h11.303c-.522 2.77-2.083 5.12-4.303 6.703v5.258h6.967C42.041 36.24 44 30.549 44 24c0-1.341-.138-2.65-.389-3.917z"/>
            <path fill="#34A853" d="M24 44c5.4 0 9.917-1.787 13.223-4.839l-6.967-5.258C28.41 35.4 26.4 36 24 36c-5.167 0-9.544-3.49-11.1-8.178H5.702v5.419C8.99 39.3 16.12 44 24 44z"/>
            <path fill="#FBBC05" d="M12.9 27.822A12 12 0 0 1 12.25 24c0-1.326.227-2.61.65-3.822V14.76H5.702A19.96 19.96 0 0 0 4 24c0 3.24.775 6.307 2.143 9.019L12.9 27.822z"/>
            <path fill="#EA4335" d="M24 11.6c2.94 0 5.58 1.01 7.65 3.01l5.73-5.73C33.91 5.6 29.4 4 24 4 16.12 4 8.99 8.7 5.702 15.981l7.198 5.419C14.456 16.29 18.833 11.6 24 11.6z"/>
        </svg>
        <span data-firebase-btn-label>Continue with Google</span>
    </button>

    <script type="module">
        import { initializeApp, getApps } from 'https://www.gstatic.com/firebasejs/10.14.1/firebase-app.js';
        import { getAuth, GoogleAuthProvider, signInWithPopup } from 'https://www.gstatic.com/firebasejs/10.14.1/firebase-auth.js';

        const button = document.querySelector('[data-firebase-google-btn]');
        const label = document.querySelector('[data-firebase-btn-label]');
        const errorBox = document.querySelector('[data-firebase-error]');

        if (button) {
            const firebaseConfig = @json($firebaseClientConfig);
            const app = getApps().length ? getApps()[0] : initializeApp(firebaseConfig);
            const auth = getAuth(app);
            const provider = new GoogleAuthProvider();
            provider.setCustomParameters({ prompt: 'select_account' });

            button.addEventListener('click', async function () {
                if (errorBox) {
                    errorBox.hidden = true;
                    errorBox.textContent = '';
                }
                button.disabled = true;
                if (label) {
                    label.textContent = 'Connecting to Google...';
                }

                try {
                    const credential = await signInWithPopup(auth, provider);
                    const idToken = await credential.user.getIdToken();
                    const response = await fetch(@json($firebaseEndpoint), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json($csrfToken),
                        },
                        body: JSON.stringify({ id_token: idToken }),
                    });

                    const payload = await response.json().catch(function () { return {}; });
                    if (!response.ok || !payload.redirect) {
                        throw new Error(payload.message || 'Google sign-in could not be completed.');
                    }

                    window.location.replace(payload.redirect);
                } catch (err) {
                    const code = err && err.code ? err.code : '';
                    let message = err && err.message ? err.message : 'Google sign-in failed. Please try again.';
                    if (code === 'auth/popup-closed-by-user') {
                        message = 'Google sign-in was cancelled. Try again if you want to continue.';
                    } else if (code === 'auth/configuration-not-found' || code === 'auth/operation-not-allowed') {
                        message = 'Google sign-in is not enabled yet in Firebase Console (Authentication → Sign-in method → Google).';
                    } else if (code === 'auth/unauthorized-domain') {
                        message = 'Add ' + window.location.hostname + ' under Firebase Console → Authentication → Settings → Authorized domains.';
                    }
                    if (errorBox) {
                        errorBox.textContent = message;
                        errorBox.hidden = false;
                    }
                    button.disabled = false;
                    if (label) {
                        label.textContent = 'Continue with Google';
                    }
                }
            });
        }
    </script>
@else
    <a class="google-signin-btn" href="{{ route('google.redirect') }}">
        <svg class="google-signin-icon" viewBox="0 0 48 48" aria-hidden="true">
            <path fill="#4285F4" d="M43.611 20.083H42V20H24v8h11.303c-.522 2.77-2.083 5.12-4.303 6.703v5.258h6.967C42.041 36.24 44 30.549 44 24c0-1.341-.138-2.65-.389-3.917z"/>
            <path fill="#34A853" d="M24 44c5.4 0 9.917-1.787 13.223-4.839l-6.967-5.258C28.41 35.4 26.4 36 24 36c-5.167 0-9.544-3.49-11.1-8.178H5.702v5.419C8.99 39.3 16.12 44 24 44z"/>
            <path fill="#FBBC05" d="M12.9 27.822A12 12 0 0 1 12.25 24c0-1.326.227-2.61.65-3.822V14.76H5.702A19.96 19.96 0 0 0 4 24c0 3.24.775 6.307 2.143 9.019L12.9 27.822z"/>
            <path fill="#EA4335" d="M24 11.6c2.94 0 5.58 1.01 7.65 3.01l5.73-5.73C33.91 5.6 29.4 4 24 4 16.12 4 8.99 8.7 5.702 15.981l7.198 5.419C14.456 16.29 18.833 11.6 24 11.6z"/>
        </svg>
        <span>Continue with Google</span>
    </a>
@endif
