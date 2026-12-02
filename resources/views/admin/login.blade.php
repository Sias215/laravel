@extends('admin.layout')

@section('title', '后台登录')

@section('body')
    <main class="flex min-h-screen items-center justify-center bg-gray-50 px-4 py-12">
        <form class="w-full max-w-md rounded-xl bg-white p-8 shadow-sm ring-1 ring-gray-950/5" id="login-form">
            <div class="mb-6 flex flex-col items-center text-center">
                <span class="mb-4 grid size-12 place-items-center rounded-xl bg-primary-600 text-white">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M3.75 20.25h16.5M4.5 20.25V9.75L12 4.5l7.5 5.25v10.5" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                        <path d="M9.75 20.25v-5.5h4.5v5.5" stroke="currentColor" stroke-width="1.6"/>
                    </svg>
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-gray-950">登录</h1>
                <p class="mt-1 text-sm text-gray-500">物业管理系统</p>
            </div>
            <div class="fi-notice-error" id="login-error" role="alert" style="display:none"></div>
            <div class="grid gap-6">
                <label class="fi-label" for="username">账号
                    <input class="fi-input" id="username" name="username" autocomplete="username" required maxlength="50">
                </label>
                <label class="fi-label" for="password">密码
                    <input class="fi-input" id="password" name="password" type="password" autocomplete="current-password" required maxlength="100">
                </label>
                <button class="fi-btn fi-btn-primary w-full" type="submit" id="submit-button">登录</button>
            </div>
            @if (app()->environment('local'))
                <p class="mt-4 text-center text-xs text-gray-500">本地默认账号 admin，密码 12345678!</p>
            @endif
        </form>
    </main>
@endsection

@section('scripts')
    <script>
        const tokenKey = 'admin_token';
        const existingToken = localStorage.getItem(tokenKey);

        if (existingToken) {
            fetch('/api/admin/me', {
                headers: {
                    Accept: 'application/json',
                    Authorization: 'Bearer ' + existingToken,
                },
            }).then((response) => {
                if (response.ok) {
                    window.location.replace('/admin');
                } else {
                    localStorage.removeItem(tokenKey);
                }
            });
        }

        const form = document.getElementById('login-form');
        const errorBox = document.getElementById('login-error');
        const submitButton = document.getElementById('submit-button');

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            errorBox.style.display = 'none';
            submitButton.disabled = true;
            submitButton.textContent = '登录中…';

            try {
                const response = await fetch('/api/admin/login', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        username: form.username.value.trim(),
                        password: form.password.value,
                    }),
                });
                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(payload.message || '登录失败');
                }

                localStorage.setItem(tokenKey, payload.data.token);
                window.location.assign('/admin');
            } catch (error) {
                errorBox.textContent = error.message || '登录失败';
                errorBox.style.display = 'block';
                submitButton.disabled = false;
                submitButton.textContent = '登录';
            }
        });
    </script>
@endsection
