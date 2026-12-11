import React, {useEffect, useRef, useState} from 'react';
import {createRoot} from 'react-dom/client';

const actions = {
    login: ['Войти', 'POST', '/api/login', ['email', 'password']],
    register: ['Зарегистрироваться', 'POST', '/api/register', ['name', 'email', 'password']],
    profile: ['Сохранить профиль', 'PATCH', '/api/me', ['name', 'email', 'current_password']],
    password: ['Сменить пароль', 'PATCH', '/api/me/password', ['current_password', 'new_password']],
    logout: ['Выйти', 'POST', '/api/logout', []],
};
const successMessages = {
    register: 'Аккаунт создан.',
    profile: 'Профиль сохранён.',
    password: 'Пароль изменён.',
    logout: 'Вы вышли из аккаунта.',
};
const labels = {name:'Имя', email:'Email', password:'Пароль', current_password:'Текущий пароль', new_password:'Новый пароль'};

async function request(path, options) {
    const response = await fetch(path, options);
    const json = response.status === 204 ? null : await response.json().catch(() => null);
    const result = {status: response.status, json};
    if (!response.ok) {
        const retryAfter = Number(response.headers.get('Retry-After')) || 0;
        const reason = json?.error?.message || 'Запрос отклонён';
        const message = retryAfter > 0 ? reason + '. Повторите через ' + retryAfter + ' с.' : reason;
        throw Object.assign(new Error(message), {result, retryAfter});
    }
    return result;
}

async function prepareForm(mode) {
    if (mode === 'logout') return {csrf: (await request('/api/csrf')).json.data.csrf_token};
    const token = (await request('/api/forms/' + mode + '/token')).json.data;
    return formCredentials(token, token.csrf_token);
}

function formCredentials(token, csrf) {
    const now = performance.now();
    return {
        csrf,
        token: token.form_token,
        readyAt: now + token.min_delay * 1000,
        expiresAt: now + (token.expires_in - 1) * 1000,
    };
}

const sessionHint = 'auth-cabinet-signed-in';

function rememberSession(signedIn) {
    try {
        if (signedIn) localStorage.setItem(sessionHint, '1');
        else localStorage.removeItem(sessionHint);
    } catch {
        // The cabinet also works when browser storage is disabled.
    }
}

function hasSessionHint() {
    try {
        return localStorage.getItem(sessionHint) === '1';
    } catch {
        return false;
    }
}

const normalizeEmail = email => email.trim().toLowerCase();

function App() {
    const [user, setUser] = useState(null);
    const [profileEmail, setProfileEmail] = useState('');
    const [mode, setMode] = useState('login');
    const [busy, setBusy] = useState(true);
    const [message, setMessage] = useState(null);
    const [errors, setErrors] = useState({});

    const prepared = useRef(new Map());
    const sessionVersion = useRef(0);

    function formTokens() {
        if (prepared.current.has(mode)) return prepared.current.get(mode);
        const pending = prepareForm(mode);
        prepared.current.set(mode, pending);
        pending.catch(error => {
            setTimeout(() => {
                if (prepared.current.get(mode) === pending) prepared.current.delete(mode);
            }, Math.max(1, error.retryAfter || 0) * 1000);
        });
        return pending;
    }

    function select(next) {
        if (next === 'profile') setProfileEmail(user?.email || '');
        setMode(next);
        setErrors({});
        setMessage(null);
    }

    async function readProfile() {
        const version = sessionVersion.current;
        setBusy(true);
        try {
            const response = await request('/api/me');
            if (version !== sessionVersion.current) return;
            setUser(response.json.data);
            select('profile');
            setProfileEmail(response.json.data.email);
        } catch (error) {
            if (version !== sessionVersion.current) return;
            if (error.result?.status === 401) rememberSession(false);
            else handleError(error);
        } finally {
            if (version === sessionVersion.current) setBusy(false);
        }
    }

    function handleError(error) {
        const response = error.result;
        if (response?.status === 401) {
            rememberSession(false);
            prepared.current.clear();
            setUser(null);
            select('login');
        }
        setErrors(response?.json?.error?.fields || {});
        setMessage({type: 'error', text: error.message});
    }

    useEffect(() => {
        function syncLogout(event) {
            if (event.storageArea !== localStorage || event.key !== sessionHint || event.newValue !== null) return;
            sessionVersion.current++;
            prepared.current.clear();
            setUser(null);
            setProfileEmail('');
            select('login');
            setBusy(false);
        }

        window.addEventListener('storage', syncLogout);
        if (hasSessionHint()) readProfile();
        else setBusy(false);
        return () => window.removeEventListener('storage', syncLogout);
    }, []);

    function prepareOnInteraction(event) {
        if (!busy && event.target.tagName === 'INPUT') formTokens();
    }

    async function submit(event) {
        event.preventDefault();
        if (busy) return;
        const version = sessionVersion.current;
        const form = event.currentTarget;
        const body = Object.fromEntries(new FormData(form));
        if (mode === 'profile' && normalizeEmail(body.email) === normalizeEmail(user.email)) {
            delete body.email;
            delete body.current_password;
        }
        setBusy(true);
        setErrors({});
        setMessage(null);
        try {
            let tokens = await formTokens();
            if (version !== sessionVersion.current) return;
            prepared.current.delete(mode);
            if (tokens.expiresAt <= performance.now()) tokens = await prepareForm(mode);
            if (tokens.token) {
                body.form_token = tokens.token;
                const remaining = tokens.readyAt - performance.now();
                if (remaining > 0) await new Promise(resolve => setTimeout(resolve, remaining));
            }
            if (version !== sessionVersion.current) return;
            const [,method,path] = actions[mode];
            const response = await request(path, {method, headers: {
                'Content-Type':'application/json', 'X-CSRF-Token':tokens.csrf,
            }, body: JSON.stringify(body)});
            if (version !== sessionVersion.current) return;
            if (mode === 'profile' && response.json?.next_token) {
                const next = formCredentials(response.json.next_token, tokens.csrf);
                prepared.current.set(mode, Promise.resolve(next));
            } else if (mode !== 'profile') {
                prepared.current.clear();
            }
            form.reset();
            if (mode === 'logout') {
                rememberSession(false);
                setUser(null);
                select('login');
            } else if (response.json?.data) {
                setUser(response.json.data);
                select('profile');
                setProfileEmail(response.json.data.email);
                rememberSession(true);
            }
            const success = successMessages[mode];
            if (success) setMessage({type: 'success', text: success});
        } catch (error) {
            if (version === sessionVersion.current) handleError(error);
        } finally {
            if (version === sessionVersion.current) setBusy(false);
        }
    }

    const [title,,,fields] = actions[mode];
    const changingEmail = mode === 'profile' && normalizeEmail(profileEmail) !== normalizeEmail(user.email);
    const visibleFields = mode === 'profile' && !changingEmail ? fields.filter(name => name !== 'current_password') : fields;
    return <>
        <header><h1>Личный кабинет</h1>{user && <p>{user.email}</p>}</header>
        <section><nav aria-label="Действия">
            {(user ? ['profile','password','logout'] : ['login','register']).map(action =>
                <button key={action} disabled={busy} aria-pressed={mode === action} onClick={() => select(action)}>
                    {({profile:'Профиль',password:'Пароль',logout:'Выход',login:'Вход',register:'Регистрация'})[action]}
                </button>)}
        </nav>
        <form key={mode + (user?.updated_at || '')} onInput={prepareOnInteraction} onSubmit={submit}>
            {visibleFields.map(name => <label key={name}>{labels[name]}
                <input name={name} {...(mode === 'profile' && name === 'email'
                    ? {value: profileEmail, onChange: event => setProfileEmail(event.target.value)}
                    : {defaultValue: mode === 'profile' && name === 'name' ? user.name : ''})}
                    type={name.includes('password') ? 'password' : name === 'email' ? 'email' : 'text'}
                    autoComplete={name.includes('password') ? (mode === 'register' || name === 'new_password' ? 'new-password' : 'current-password') : name}
                    aria-invalid={Boolean(errors[name])} aria-describedby={errors[name] ? name+'-error' : undefined}
                    required/>
                {errors[name] && <small id={name+'-error'}>{errors[name]}</small>}
            </label>)}
            {mode === 'profile' && <p>Для смены email укажите текущий пароль.</p>}
            {['register','password'].includes(mode) && <p>От 8 символов, включая заглавную и строчную буквы, цифру и спецсимвол.</p>}
            <button disabled={busy}>{title}</button>
        </form>
        <p role="status" className={busy ? undefined : message?.type}>
            {busy ? 'Выполняется запрос…' : errors.form_token || message?.text}
        </p>
        </section></>;
}
createRoot(document.getElementById('root')).render(<App/>);
