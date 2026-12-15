import React from 'react';
import { AuthLayout } from './AuthLayout';
import { ForgotPasswordForm } from './ForgotPasswordForm';

export interface ForgotPasswordPageProps {
  sendOtpUrl: string;
  csrfName: string;
  csrfHash: string;
  logoUrl: string;
  signInUrl: string;
  version: string;
  failedMsg: string;
  successMsg: string;
}

export const ForgotPasswordPage: React.FC<ForgotPasswordPageProps> = ({
  sendOtpUrl,
  csrfName,
  csrfHash,
  logoUrl,
  signInUrl,
  version,
  failedMsg,
  successMsg,
}) => (
  <AuthLayout logoUrl={logoUrl} version={version}>
    {(entryReady) => (
      <ForgotPasswordForm
        sendOtpUrl={sendOtpUrl}
        csrfName={csrfName}
        csrfHash={csrfHash}
        signInUrl={signInUrl}
        failedMsg={failedMsg}
        successMsg={successMsg}
        entryReady={entryReady}
      />
    )}
  </AuthLayout>
);

export default ForgotPasswordPage;
