import { Form, Head } from '@inertiajs/react';
import { Lock, Mail } from 'lucide-react';
import { type ReactNode, useState } from 'react';
import { AuthBackground } from '@/components/auth/AuthBackground';
import { AuthSphere } from '@/components/auth/AuthSphere';
import { AuthWavePanel } from '@/components/auth/AuthWavePanel';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store as loginStore } from '@/routes/login';
import { email as passwordEmail } from '@/routes/password';

type Props = {
    status?: string;
    canResetPassword: boolean;
};

export default function Login({ status, canResetPassword }: Props) {
    const [mode, setMode] = useState<'login' | 'forgot'>('login');
    const [showPassword, setShowPassword] = useState(false);
    const isForgot = mode === 'forgot';

    return (
        <div className="relative flex min-h-screen items-center justify-center p-4 sm:p-6">
            <Head title={isForgot ? 'Forgot password' : 'Log in'} />
            <AuthBackground />

            <div className="relative z-10 flex w-full max-w-[1060px] flex-col overflow-hidden rounded-[26px] border border-white/15 bg-white shadow-[0_32px_70px_-15px_rgba(4,15,42,0.55)] md:min-h-[640px] md:flex-row">
                {/* Mobile Curved Header */}
                <div className="relative flex flex-col justify-between overflow-hidden bg-gradient-to-br from-[#2859A5] via-[#194A96] to-[#0B2C63] p-7 text-white md:hidden">
                    <AuthSphere size={96} className="absolute -right-6 -bottom-8 opacity-80" />
                    <div className="relative z-10 flex items-center gap-2 text-sm font-semibold">
                        <span className="inline-flex h-7 w-7 items-center justify-center rounded-full bg-white/20 text-xs font-bold">
                            R
                        </span>
                        <span>Restaurant POS</span>
                    </div>
                    <div className="relative z-10 mt-5">
                        <h1 className="text-2xl font-extrabold uppercase tracking-tight">
                            {isForgot ? 'Hello, Friend' : 'Welcome Back'}
                        </h1>
                        <p className="mt-1 text-xs text-blue-100/90">
                            {isForgot ? "Let's get you back to work." : 'Your restaurant. One place.'}
                        </p>
                    </div>
                </div>

                {/* Animated SVG Wave Panel (Desktop) */}
                <AuthWavePanel side={isForgot ? 'right' : 'left'} />

                {/* 3D Floating Spheres (Desktop) */}
                <AuthSphere
                    size={210}
                    className={`absolute -bottom-16 hidden transition-all duration-700 ease-in-out md:block ${
                        isForgot ? 'right-[32%]' : '-left-12'
                    }`}
                />
                <AuthSphere
                    size={120}
                    className={`absolute bottom-14 hidden transition-all duration-700 ease-in-out md:block ${
                        isForgot ? 'right-10' : 'left-[33%]'
                    }`}
                />
                <AuthSphere
                    size={68}
                    className={`absolute -bottom-5 hidden opacity-85 transition-all duration-700 ease-in-out md:block ${
                        isForgot ? 'left-6' : 'right-6'
                    }`}
                />

                {/* Left Branding Content (Sign In Mode) */}
                <div
                    className={`relative z-10 hidden w-1/2 flex-col justify-between p-12 text-white transition-all duration-300 md:flex ${
                        isForgot ? 'pointer-events-none opacity-0 -translate-x-4' : 'opacity-100 translate-x-0 delay-200'
                    }`}
                >
                    <div className="flex items-center gap-2.5 text-base font-semibold tracking-tight">
                        <span className="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/20 text-sm font-bold backdrop-blur-sm">
                            R
                        </span>
                        <span>Restaurant POS</span>
                    </div>

                    <div className="my-auto max-w-sm space-y-3">
                        <h1 className="text-4xl font-extrabold uppercase tracking-tight">
                            Welcome Back
                        </h1>
                        <p className="text-xs font-semibold uppercase tracking-widest text-blue-200">
                            Your restaurant. One place.
                        </p>
                        <p className="text-sm leading-relaxed text-blue-100/90">
                            Manage your orders, kitchen, sales and daily restaurant operations from one powerful workspace.
                        </p>
                    </div>

                    <div className="text-xs text-blue-200/75">
                        UK Offline-First Restaurant Platform
                    </div>
                </div>

                {/* Right Branding Content (Forgot Password Mode) */}
                <div
                    className={`pointer-events-none absolute inset-y-0 right-0 z-10 hidden w-1/2 flex-col justify-between p-12 text-white transition-all duration-300 md:flex ${
                        isForgot ? 'opacity-100 translate-x-0 delay-200' : 'opacity-0 translate-x-4'
                    }`}
                >
                    <div className="flex items-center justify-end gap-2.5 text-base font-semibold tracking-tight">
                        <span>Restaurant POS</span>
                        <span className="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/20 text-sm font-bold backdrop-blur-sm">
                            R
                        </span>
                    </div>

                    <div className="my-auto ml-auto max-w-sm space-y-3 text-right">
                        <h1 className="text-4xl font-extrabold uppercase tracking-tight">
                            Hello, Friend
                        </h1>
                        <p className="text-xs font-semibold uppercase tracking-widest text-blue-200">
                            Let&apos;s get you back to work.
                        </p>
                        <p className="text-sm leading-relaxed text-blue-100/90">
                            Enter your registered email address to recover access to your restaurant workspace.
                        </p>
                    </div>

                    <div className="text-right text-xs text-blue-200/75">
                        UK Offline-First Restaurant Platform
                    </div>
                </div>

                {/* Right Form Area: Sign In */}
                <div
                    className={`relative z-10 flex w-full flex-col justify-center p-8 transition-all duration-300 sm:p-12 md:w-1/2 ${
                        isForgot ? 'pointer-events-none hidden md:flex md:opacity-0 md:translate-x-6' : 'opacity-100 translate-x-0 delay-150'
                    }`}
                >
                    <div className="mx-auto w-full max-w-[340px]">
                        <div className="mb-6">
                            <h2 className="text-2xl font-bold tracking-tight text-[#092551]">
                                Sign in
                            </h2>
                            <p className="mt-1 text-xs text-slate-500">
                                Sign in to access your restaurant workspace.
                            </p>
                        </div>

                        {status && (
                            <div className="mb-4 rounded-xl bg-emerald-50 p-3 text-xs font-medium text-emerald-700">
                                {status}
                            </div>
                        )}

                        <Form
                            {...loginStore.form()}
                            resetOnSuccess={['password']}
                            className="flex flex-col gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="email" className="text-xs font-medium text-slate-600">
                                            Email
                                        </Label>
                                        <div className="relative">
                                            <Mail className="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                            <Input
                                                id="email"
                                                type="email"
                                                name="email"
                                                required
                                                autoFocus={!isForgot}
                                                tabIndex={isForgot ? -1 : 1}
                                                autoComplete="email"
                                                placeholder="email@example.com"
                                                className="h-11 rounded-xl border-transparent bg-[#E5EBF3] pl-10 text-slate-900 placeholder:text-slate-400 focus-visible:border-blue-500 focus-visible:bg-white focus-visible:ring-blue-500/20"
                                            />
                                        </div>
                                        <InputError message={errors.email} />
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="password" className="text-xs font-medium text-slate-600">
                                            Password
                                        </Label>
                                        <div className="relative">
                                            <Lock className="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                            <Input
                                                id="password"
                                                type={showPassword ? 'text' : 'password'}
                                                name="password"
                                                required
                                                tabIndex={isForgot ? -1 : 2}
                                                autoComplete="current-password"
                                                placeholder="Password"
                                                className="h-11 rounded-xl border-transparent bg-[#E5EBF3] pr-16 pl-10 text-slate-900 placeholder:text-slate-400 focus-visible:border-blue-500 focus-visible:bg-white focus-visible:ring-blue-500/20"
                                            />
                                            <button
                                                type="button"
                                                tabIndex={isForgot ? -1 : 3}
                                                onClick={() => setShowPassword((v) => !v)}
                                                className="absolute top-1/2 right-3 -translate-y-1/2 text-[11px] font-bold tracking-wider text-slate-500 hover:text-blue-700"
                                            >
                                                {showPassword ? 'HIDE' : 'SHOW'}
                                            </button>
                                        </div>
                                        <InputError message={errors.password} />
                                    </div>

                                    <div className="flex items-center justify-between pt-0.5 text-xs">
                                        <div className="flex items-center space-x-2">
                                            <Checkbox id="remember" name="remember" tabIndex={isForgot ? -1 : 4} />
                                            <Label htmlFor="remember" className="font-normal text-slate-600">
                                                Remember me
                                            </Label>
                                        </div>
                                        {canResetPassword && (
                                            <button
                                                type="button"
                                                tabIndex={isForgot ? -1 : 5}
                                                onClick={() => setMode('forgot')}
                                                className="font-medium text-[#2057B6] hover:underline"
                                            >
                                                Forgot password?
                                            </button>
                                        )}
                                    </div>

                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        tabIndex={isForgot ? -1 : 6}
                                        data-test="login-button"
                                        className="mt-1 h-11 w-full rounded-xl bg-gradient-to-r from-[#2057B6] to-[#174BA2] font-semibold text-white shadow-lg shadow-blue-900/25 hover:opacity-95"
                                    >
                                        {processing && <Spinner />}
                                        Sign in
                                    </Button>
                                </>
                            )}
                        </Form>

                        <div className="mt-4">
                            <PasskeyVerify />
                        </div>
                    </div>
                </div>

                {/* Left Form Area: Forgot Password */}
                <div
                    className={`relative z-10 flex w-full flex-col justify-center p-8 transition-all duration-300 sm:p-12 md:absolute md:inset-y-0 md:left-0 md:w-1/2 ${
                        isForgot ? 'opacity-100 translate-x-0 delay-150' : 'pointer-events-none hidden md:flex md:opacity-0 md:-translate-x-6'
                    }`}
                >
                    <div className="mx-auto w-full max-w-[340px]">
                        <div className="mb-6">
                            <h2 className="text-2xl font-bold tracking-tight text-[#092551]">
                                Recover access
                            </h2>
                            <p className="mt-1 text-xs text-slate-500">
                                We&apos;ll email you a password reset link.
                            </p>
                        </div>

                        <Form {...passwordEmail.form()} className="flex flex-col gap-4">
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="forgot-email" className="text-xs font-medium text-slate-600">
                                            Registered email
                                        </Label>
                                        <div className="relative">
                                            <Mail className="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                            <Input
                                                id="forgot-email"
                                                type="email"
                                                name="email"
                                                required
                                                autoFocus={isForgot}
                                                tabIndex={isForgot ? 1 : -1}
                                                autoComplete="email"
                                                placeholder="email@example.com"
                                                className="h-11 rounded-xl border-transparent bg-[#E5EBF3] pl-10 text-slate-900 placeholder:text-slate-400 focus-visible:border-blue-500 focus-visible:bg-white focus-visible:ring-blue-500/20"
                                            />
                                        </div>
                                        <InputError message={errors.email} />
                                    </div>

                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        tabIndex={isForgot ? 2 : -1}
                                        className="mt-1 h-11 w-full rounded-xl bg-gradient-to-r from-[#2057B6] to-[#174BA2] font-semibold text-white shadow-lg shadow-blue-900/25 hover:opacity-95"
                                    >
                                        {processing && <Spinner />}
                                        Send reset link
                                    </Button>
                                </>
                            )}
                        </Form>

                        <div className="mt-5 text-center text-xs text-slate-500">
                            Remembered your password?{' '}
                            <button
                                type="button"
                                tabIndex={isForgot ? 3 : -1}
                                onClick={() => setMode('login')}
                                className="font-semibold text-[#2057B6] hover:underline"
                            >
                                Back to Sign in
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}

Login.layout = (page: ReactNode) => page;
