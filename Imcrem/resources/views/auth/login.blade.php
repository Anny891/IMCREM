<x-guest-layout>
    <main class="login-shell">
        <section class="login-brand" aria-labelledby="brand-title">
            <div class="brand-lockup">
                <span class="brand-mark brand-mark--large" aria-hidden="true">↗</span>
                <span class="brand-name">IMCREM</span>
            </div>
            <p class="brand-meaning">Impulso · Crecimiento · Emprendimiento</p>
            <p class="brand-tagline">Conecta, emprende y crece.</p>
            <div class="growth-illustration" aria-hidden="true">
                <svg viewBox="0 0 480 300" role="img">
                    <path class="illustration-line" d="M36 255h408" />
                    <path class="illustration-line" d="M66 232 154 170l69 34 112-118 78 55" />
                    <path class="illustration-line" d="m352 86 23 2-3 23" />
                    <rect class="illustration-card" x="75" y="198" width="44" height="34" rx="8" />
                    <rect class="illustration-card" x="142" y="151" width="44" height="81" rx="8" />
                    <rect class="illustration-card" x="209" y="181" width="44" height="51" rx="8" />
                    <rect class="illustration-card" x="276" y="105" width="44" height="127" rx="8" />
                </svg>
            </div>
            <div class="brand-message">
                <strong id="brand-title">Tu negocio, un paso más adelante.</strong>
                <span>Gestiona, organiza y haz crecer tu empresa desde un solo lugar.</span>
            </div>
        </section>

        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-panel__inner">
                <span class="eyebrow">Acceso seguro</span>
                <h1 id="login-title">Bienvenido de nuevo</h1>
                <p class="login-intro">Ingresa a tu espacio de trabajo para continuar.</p>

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
                        <span class="input-icon" aria-hidden="true">◎</span>
                        <input id="username" name="username" type="text" value="{{ old('username') }}"
                            autocomplete="off" required autofocus placeholder="Escribe tu usuario">
                    </div>

                    <label for="password">Contraseña</label>
                    <div class="input-wrap">
                        <span class="input-icon" aria-hidden="true">◆</span>
                        <input id="password" name="password" type="password" autocomplete="off" required
                            placeholder="Escribe tu contraseña">
                        <button class="password-toggle" type="button" data-password-toggle="password"
                            aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
                    </div>

                    <button class="button button--primary button--wide" type="submit" data-login-submit>
                        <span data-submit-label>Iniciar sesión</span>
                        <span class="button-spinner" aria-hidden="true"></span>
                    </button>
                </form>

                <p class="secure-note"><span aria-hidden="true">▣</span> Tu acceso está protegido y es privado.</p>
                <p class="login-footer">IMCREM · Conecta, emprende y crece.</p>
            </div>
        </section>
    </main>
</x-guest-layout>
