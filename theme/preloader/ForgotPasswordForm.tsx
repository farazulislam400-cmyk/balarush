import React, { useEffect, useRef, useState } from 'react';
import { AnimatePresence, motion, useReducedMotion } from 'framer-motion';
import {
  AlertCircle,
  CheckCircle2,
  Loader2,
  Mail,
  X,
} from 'lucide-react';
import { AuthCard } from './AuthCard';

export interface ForgotPasswordFormProps {
  sendOtpUrl: string;
  csrfName: string;
  csrfHash: string;
  signInUrl: string;
  failedMsg: string;
  successMsg: string;
  entryReady: boolean;
}

export const ForgotPasswordForm: React.FC<ForgotPasswordFormProps> = ({
  sendOtpUrl,
  csrfName,
  csrfHash,
  signInUrl,
  failedMsg,
  successMsg,
  entryReady,
}) => {
  const prefersReducedMotion = !!useReducedMotion();
  const formRef = useRef<HTMLFormElement | null>(null);
  const emailRef = useRef<HTMLInputElement | null>(null);

  const [email, setEmail] = useState<string>('');
  const [emailError, setEmailError] = useState<string>('');
  const [shakeKey, setShakeKey] = useState<number>(0);

  const [serverError, setServerError] = useState<string>(failedMsg.trim());
  const [serverSuccess] = useState<string>(successMsg.trim());
  const [isSubmitting, setIsSubmitting] = useState<boolean>(false);

  useEffect(() => {
    if (!entryReady || serverSuccess) return;
    const t = window.setTimeout(() => {
      emailRef.current?.focus();
    }, 280);
    return () => window.clearTimeout(t);
  }, [entryReady, serverSuccess]);

  const handleSubmit = (ev: React.FormEvent<HTMLFormElement>) => {
    if (isSubmitting) {
      ev.preventDefault();
      return;
    }

    const trimmed = email.trim();
    if (!trimmed) {
      ev.preventDefault();
      setEmailError('Please enter your email address.');
      setShakeKey((k) => k + 1);
      emailRef.current?.focus();
      return;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmed)) {
      ev.preventDefault();
      setEmailError('Please enter a valid email address.');
      setShakeKey((k) => k + 1);
      emailRef.current?.focus();
      return;
    }

    setEmailError('');
    setIsSubmitting(true);
    ev.preventDefault();
    window.setTimeout(() => {
      formRef.current?.submit();
    }, 60);
  };

  const shakeAnim = prefersReducedMotion ? undefined : { x: [0, -6, 6, -4, 4, 0] };

  return (
    <AuthCard ariaLabel="Forgot password" entryReady={entryReady}>
      {serverSuccess ? (
        <div className="bsh-card-success-view" role="status" aria-live="polite">
          <CheckCircle2 size={44} className="bsh-card-success-icon" aria-hidden="true" />
          <h2 className="bsh-card-success-title">Check your email</h2>
          <p className="bsh-card-success-msg">{serverSuccess}</p>
          <a href={signInUrl} className="bsh-card-link">
            &larr; Back to Sign In
          </a>
        </div>
      ) : (
        <>
          <header className="bsh-card-header">
            <h2 className="bsh-card-heading">Forgot password?</h2>
            <p className="bsh-card-subheading">
              Enter your email and we&apos;ll send you a link to reset your password.
            </p>
          </header>

          <AnimatePresence>
            {serverError && (
              <motion.div
                key="bsh-forgot-error"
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
          </AnimatePresence>

          <form
            ref={formRef}
            id="password-form"
            action={sendOtpUrl}
            method="post"
            onSubmit={handleSubmit}
            noValidate
          >
            <input type="hidden" name={csrfName} value={csrfHash} />

            {/* Email Field */}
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
                Email
              </label>
              <motion.div
                key={`forgot-email-${shakeKey}`}
                animate={shakeKey > 0 ? shakeAnim : undefined}
                transition={{ duration: 0.34, ease: 'easeInOut' }}
                className={['bsh-card-input-shell', emailError ? 'has-error' : ''].join(' ')}
              >
                <Mail size={18} className="bsh-card-icon-left" aria-hidden="true" />
                <input
                  ref={emailRef}
                  type="email"
                  id="email"
                  name="email"
                  className="bsh-card-input"
                  placeholder="Email"
                  autoComplete="email"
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

            {/* Submit Button */}
            <motion.div
              className="bsh-card-submit-wrap"
              initial={prefersReducedMotion ? { opacity: 0 } : { opacity: 0, y: 10 }}
              animate={
                entryReady
                  ? {
                      opacity: 1,
                      y: 0,
                      transition: { delay: prefersReducedMotion ? 0 : 0.28, duration: 0.3 },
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
                      <span>Sending&hellip;</span>
                    </>
                  ) : (
                    'Send reset link'
                  )}
                </span>
              </button>
            </motion.div>

            {/* Back to Sign In Link */}
            <motion.div
              className="bsh-card-back-row"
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
              <a href={signInUrl} className="bsh-card-link">
                &larr; Back to Sign In
              </a>
            </motion.div>
          </form>
        </>
      )}
    </AuthCard>
  );
};

export default ForgotPasswordForm;
