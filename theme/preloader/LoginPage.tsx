import React from 'react';
import { AuthLayout } from './AuthLayout';
import { LoginForm } from './LoginForm';

export interface LoginPageProps {
  verifyUrl: string;
  csrfName: string;
  csrfHash: string;
  logoUrl: string;
  forgotUrl: string;
  registerUrl: string;
  showRegister: boolean;
  version: string;
  failedMsg: string;
  successMsg: string;
  signInLabel: string;
  forgotLabel: string;
  registerLabel: string;
  welcomeSubtitle: string;
}

export const LoginPage: React.FC<LoginPageProps> = ({
  verifyUrl,
  csrfName,
  csrfHash,
  logoUrl,
  forgotUrl,
  registerUrl,
  showRegister,
  version,
  failedMsg,
  successMsg,
  signInLabel,
  forgotLabel,
  registerLabel,
  welcomeSubtitle,
}) => (
  <AuthLayout logoUrl={logoUrl} version={version}>
    {(entryReady) => (
      <LoginForm
        verifyUrl={verifyUrl}
        csrfName={csrfName}
        csrfHash={csrfHash}
        forgotUrl={forgotUrl}
        registerUrl={registerUrl}
        showRegister={showRegister}
        failedMsg={failedMsg}
        successMsg={successMsg}
        signInLabel={signInLabel}
        forgotLabel={forgotLabel}
        registerLabel={registerLabel}
        welcomeSubtitle={welcomeSubtitle}
        entryReady={entryReady}
      />
    )}
  </AuthLayout>
);

export default LoginPage;
