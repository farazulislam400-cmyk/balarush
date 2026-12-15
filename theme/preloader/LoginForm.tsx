import React, { useEffect, useRef, useState } from 'react';
import { AnimatePresence, motion, useReducedMotion } from 'framer-motion';
import {
  AlertCircle,
  AlertTriangle,
  CheckCircle2,
  Eye,
  EyeOff,
  Loader2,
  Lock,
  Mail,
  X,
} from 'lucide-react';

import { AuthCard } from './AuthCard';

export interface LoginFormProps {
  verifyUrl: string;
  csrfName: string;
  csrfHash: string;
  forgotUrl: string;
  registerUrl: string;
  showRegister: boolean;
  failedMsg: string;
  successMsg: string;
  signInLabel: string;
  forgotLabel: string;
  registerLabel: string;
  welcomeSubtitle: string;
  entryReady: boolean;
}

export const LoginForm: React.FC<LoginFormProps> = ({
  verifyUrl,
  csrfName,
  csrfHash,
  forgotUrl,
  registerUrl,
  showRegister,
  failedMsg,
  successMsg,
  signInLabel,
  forgotLabel,
  registerLabel,
  welcomeSubtitle,
  entryReady,
}) => {
  const prefersReducedMotion = !!useReducedMotion();
  const formRef = useRef<HTMLFormElement | null>(null);
  const emailRef = useRef<HTMLInputElement | null>(null);
  const passRef = useRef<HTMLInputElement | null>(null);

  const [email, setEmail] = useState<string>('');
  const [password, setPassword] = useState<string>('');
  const [showPassword, setShowPassword] = useState<boolean>(false);
  const [capsLockOn, setCapsLockOn] = useState<boolean>(false);

  const [emailError, setEmailError] = useState<string>('');
  const [passError, setPassError] = useState<string>('');
  const [emailShakeKey, setEmailShakeKey] = useState<number>(0);
  const [passShakeKey, setPassShakeKey] = useState<number>(0);

  const [serverError, setServerError] = useState<string>(failedMsg.trim());
  const [serverSuccess, setServerSuccess] = useState<string>(successMsg.trim());
  const [isSubmitting, setIsSubmitting] = useState<boolean>(false);

  // Autofocus username input when card settles
  useEffect(() => {
    if (!entryReady) return;
    const t = window.setTimeout(() => {
      emailRef.current?.focus();
    }, 280);
    return () => window.clearTimeout(t);
  }, [entryReady]);

  const checkCapsLock = (ev: React.KeyboardEvent<HTMLInputElement>) => {
    if (typeof ev.getModifierState === 'function') {
      setCapsLockOn(ev.getModifierState('CapsLock'));
    }
  };

  const handleSubmit = (ev: React.FormEvent<HTMLFormElement>) => {
    if (isSubmitting) {
      ev.preventDefault();
      return;
    }

    const hasEmail = email.trim().length > 0;
    const hasPass = password.length > 0;

    if (!hasEmail || !hasPass) {
      ev.preventDefault();
      if (!hasEmail) {
        setEmailError('Please enter your email or username.');
        setEmailShakeKey((k) => k + 1);
      } else {
        setEmailError('');
      }
      if (!hasPass) {
        setPassError('Please enter your password.');
        setPassShakeKey((k) => k + 1);
      } else {
        setPassError('');
      }
      if (!hasEmail) {
        emailRef.current?.focus();
      } else {
        passRef.current?.focus();
      }
      return;
    }

    setEmailError('');
    setPassError('');
    setIsSubmitting(true);
    ev.preventDefault();
    window.setTimeout(() => {
      formRef.current?.submit();
    }, 60);
  };

  const shakeAnim = prefersReducedMotion ? undefined : { x: [0, -6, 6, -4, 4, 0] };

  return (
    <AuthCard ariaLabel="Sign in" entryReady={entryReady}>
      <header className="bsh-card-header">
        <h2 className="bsh-card-heading">Welcome back</h2>
        <p className="bsh-card-subheading">
          {welcomeSubtitle || 'Sign in to start your session'}
        </p>
      </header>

      {/* Server Error / Success Dismissible Alerts */}
      <AnimatePresence>
        {serverError && (
          <motion.div
            key="bsh-auth-error"
            className="bsh-card-alert bsh-card-alert-error"
            role="alert"
            aria-live="polite"
            initial={{ opacity: 0, y: -6 }}
            animate={{ opacity: 1, y: 0, transition: { duration: 0.2 } }}
            exit={{ opacity: 0, y: -6, transition: { duration: 0.16 } }}
          >
            <AlertCircle size={16} className="bsh-card-alert-icon" aria-hidden="true" />
            <span className="bsh-card-alert-text">{serverError}</span>
            <button
              type="button"
              className="bsh-card-alert-close"
              onClick={() => setServerError('')}
              aria-label="Dismiss error"
            >
              <X size={15} />
            </button>
          </motion.div>
        )}
        {serverSuccess && (
          <motion.div
            key="bsh-auth-success"
            className="bsh-card-alert bsh-card-alert-success"
            role="status"
            aria-live="polite"
            initial={{ opacity: 0, y: -6 }}
            animate={{ opacity: 1, y: 0, transition: { duration: 0.2 } }}
            exit={{ opacity: 0, y: -6, transition: { duration: 0.16 } }}
          >
            <CheckCircle2 size={16} className="bsh-card-alert-icon" aria-hidden="true" />
            <span className="bsh-card-alert-text">{serverSuccess}</span>
            <button
              type="button"
              className="bsh-card-alert-close"
              onClick={() => setServerSuccess('')}
              aria-label="Dismiss message"
            >
              <X size={15} />
            </button>
          </motion.div>
        )}
      </AnimatePresence>

      <form
        ref={formRef}
        id="login-form"
        action={verifyUrl}
        method="post"
        onSubmit={handleSubmit}
        noValidate
      >
        <input type="hidden" name={csrfName} value={csrfHash} />

        {/* Field 1: Email / Username */}
        <motion.div
          className="bsh-card-field"
          initial={prefersReducedMotion ? { opacity: 0 } : { opacity: 0, y: 10 }}
          animate={
            entryReady
              ? {
                  opacity: 1,
                  y: 0,
                  transition: { delay: prefersReducedMotion ? 0 : 0.22, duration: 0.32 },
                }
              : undefined
          }
        >
          <label htmlFor="email" className="bsh-card-label">
            Email or Username
          </label>
          <motion.div
            key={`email-${emailShakeKey}`}
            animate={emailShakeKey > 0 ? shakeAnim : undefined}
            transition={{ duration: 0.34, ease: 'easeInOut' }}
            className={['bsh-card-input-shell', emailError ? 'has-error' : ''].join(' ')}
          >
            <Mail size={18} className="bsh-card-icon-left" aria-hidden="true" />
            <input
              ref={emailRef}
              type="text"
              id="email"
              name="email"
              className="bsh-card-input"
              placeholder="Email/Username"
              autoComplete="username"
              value={email}
              onChange={(e) => {
                setEmail(e.target.value);
                if (emailError && e.target.value.trim()) setEmailError('');
              }}
              aria-invalid={!!emailError}
              aria-describedby={emailError ? 'email-error-msg' : undefined}
            />
          </motion.div>
          {emailError && (
            <p id="email-error-msg" className="bsh-card-error">
              {emailError}
            </p>
          )}
        </motion.div>

        {/* Field 2: Password */}
        <motion.div
          className="bsh-card-field bsh-card-field-pass"
          initial={prefersReducedMotion ? { opacity: 0 } : { opacity: 0, y: 10 }}
          animate={
            entryReady
              ? {
                  opacity: 1,
                  y: 0,
                  transition: { delay: prefersReducedMotion ? 0 : 0.28, duration: 0.32 },
                }
              : undefined
          }
        >
          <label htmlFor="pass" className="bsh-card-label">
            Password
          </label>
          <motion.div
            key={`pass-${passShakeKey}`}
            animate={passShakeKey > 0 ? shakeAnim : undefined}
            transition={{ duration: 0.34, ease: 'easeInOut' }}
            className={['bsh-card-input-shell', passError ? 'has-error' : ''].join(' ')}
          >
            <Lock size={18} className="bsh-card-icon-left" aria-hidden="true" />
            <input
              ref={passRef}
              type={showPassword ? 'text' : 'password'}
              id="pass"
              name="pass"
              className="bsh-card-input bsh-card-input-has-right"
              placeholder="Password"
              autoComplete="current-password"
              value={password}
              onChange={(e) => {
                setPassword(e.target.value);
                if (passError && e.target.value.length > 0) setPassError('');
              }}
              onKeyDown={checkCapsLock}
              onKeyUp={checkCapsLock}
              onBlur={() => setCapsLockOn(false)}
              aria-invalid={!!passError}
              aria-describedby={passError ? 'pass-error-msg' : undefined}
            />
            <button
              type="button"
              className="bsh-card-eye-btn"
              onMouseDown={(e) => e.preventDefault()}
              onClick={() => setShowPassword((s) => !s)}
              aria-label={showPassword ? 'Hide password' : 'Show password'}
              title={showPassword ? 'Hide password' : 'Show password'}
            >
              {showPassword ? <EyeOff size={18} /> : <Eye size={18} />}
            </button>
          </motion.div>

          {passError && (
            <p id="pass-error-msg" className="bsh-card-error">
              {passError}
            </p>
          )}

          <AnimatePresence>
            {capsLockOn && (
              <motion.p
                key="caps-warn"
                className="bsh-card-caps"
                initial={{ opacity: 0, y: -3 }}
                animate={{ opacity: 1, y: 0, transition: { duration: 0.16 } }}
                exit={{ opacity: 0, y: -3, transition: { duration: 0.14 } }}
              >
                <AlertTriangle size={13} aria-hidden="true" />
                <span>Caps Lock is on</span>
              </motion.p>
            )}
          </AnimatePresence>
        </motion.div>

        {/* Links Row (Remember me omitted as auth logic has no remember token) */}
        <motion.div
          className="bsh-card-links-row"
          initial={prefersReducedMotion ? { opacity: 0 } : { opacity: 0, y: 8 }}
          animate={
            entryReady
              ? {
                  opacity: 1,
                  y: 0,
                  transition: { delay: prefersReducedMotion ? 0 : 0.34, duration: 0.28 },
                }
              : undefined
          }
        >
          {showRegister ? (
            <a href={registerUrl} className="bsh-card-link">
              {registerLabel || 'Register'}
            </a>
          ) : (
            <span />
          )}
          <a href={forgotUrl} className="bsh-card-link">
            {forgotLabel || 'Forgot Password?'}
          </a>
        </motion.div>

        {/* Sign In Button (pure CSS hover brightness + shine sweep + :active scale 0.98) */}
        <motion.div
          className="bsh-card-submit-wrap"
          initial={prefersReducedMotion ? { opacity: 0 } : { opacity: 0, y: 10 }}
          animate={
            entryReady
              ? {
                  opacity: 1,
                  y: 0,
                  transition: { delay: prefersReducedMotion ? 0 : 0.4, duration: 0.3 },
                }
              : undefined
          }
        >
          <button
            type="submit"
            className="bsh-card-submit-btn"
            disabled={isSubmitting}
          >
            <span className="bsh-card-btn-label">
              {isSubmitting ? (
                <>
                  <Loader2 size={18} className="bsh-card-spinner" aria-hidden="true" />
                  <span>Signing in&hellip;</span>
                </>
              ) : (
                signInLabel || 'Sign In'
              )}
            </span>
          </button>
        </motion.div>
      </form>
    </AuthCard>
  );
};

export default LoginForm;
