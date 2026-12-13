<x-guest-layout>
    <main class="login-shell">
        <section class="login-brand" aria-labelledby="brand-title">
            <div class="brand-lockup">
                <span class="brand-mark brand-mark--large" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M6 17 17 6M9 6h8v8" /></svg>
                </span>
                <span class="brand-name">IMCREM</span>
            </div>

            <p class="brand-meaning">Impulso <span>·</span> Crecimiento <span>·</span> Emprendimiento</p>
            <span class="brand-divider" aria-hidden="true"></span>

            <div class="growth-illustration" aria-hidden="true">
                <svg viewBox="0 0 480 300" role="img">
                    <path class="illustration-grid" d="M35 255h410M35 205h410M35 155h410" />
                    <path class="illustration-line" d="M66 232 154 170l69 34 112-118 78 55" />
                    <path class="illustration-line illustration-arrow" d="m352 86 23 2-3 23" />
                    <rect class="illustration-card" x="75" y="198" width="44" height="34" rx="8" />
                    <rect class="illustration-card" x="142" y="151" width="44" height="81" rx="8" />
                    <rect class="illustration-card" x="209" y="181" width="44" height="51" rx="8" />
                    <rect class="illustration-card" x="276" y="105" width="44" height="127" rx="8" />
                    <circle class="illustration-dot" cx="366" cy="86" r="5" />
                </svg>
            </div>

            <div class="brand-message">
                <strong id="brand-title">Tu negocio, un paso más adelante.</strong>
                <span>Gestiona, organiza y haz crecer tu empresa desde un solo lugar.</span>
            </div>
        </section>

        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-panel__inner">
                <div class="login-access-badge">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2" /><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3" /></svg>
                    <span>Acceso seguro</span>
                </div>
                <h1 id="login-title">Acceso seguro a tu <span>crecimiento</span></h1>
                <p class="login-intro">Ingresa a tu espacio de trabajo y continúa con la gestión de tu negocio.</p>

                @if (session('status'))
                    <div class="alert alert--success" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert--error" role="alert">{{ $errors->first() }}</div>
                @endif

                <form class="login-form" method="POST" action="{{ route('login.store') }}" data-login-form>
                    @csrf
                    <label for="username">Nombre de usuario</label>
                    <div class="input-wrap">
                        <span class="input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5" /><path d="M5 20a7 7 0 0 1 14 0" /></svg></span>
                        <input id="username" name="username" type="text" value="{{ old('username') }}"
                            autocomplete="username" required autofocus placeholder="Escribe tu usuario">
                    </div>

                    <label for="password">Contraseña</label>
                    <div class="input-wrap">
                        <span class="input-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="10" rx="2" /><path d="M8 10V7a4 4 0 0 1 8 0v3" /></svg></span>
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                            placeholder="Escribe tu contraseña">
                        <button class="password-toggle" type="button" data-password-toggle="password"
                            aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
                    </div>

                    <button class="button button--primary button--wide" type="submit" data-login-submit>
                        <span data-submit-label>Iniciar sesión</span>
                        <span class="button-spinner" aria-hidden="true"></span>
                    </button>
                </form>

                <p class="secure-note"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 19 6v5c0 4.5-2.8 8-7 10-4.2-2-7-5.5-7-10V6l7-3Z" /></svg> Tu acceso está protegido y es privado.</p>
            </div>
        </section>
    </main>
</x-guest-layout>
