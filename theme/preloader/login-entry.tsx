import React from 'react';
import { createRoot } from 'react-dom/client';
import { LoginPage, LoginPageProps } from './LoginPage';
import { ForgotPasswordPage, ForgotPasswordPageProps } from './ForgotPasswordPage';

export function mountBshLoginPage(container: HTMLElement, props: LoginPageProps) {
  const root = createRoot(container);
  root.render(<LoginPage {...props} />);
}

export function mountBshForgotPasswordPage(
  container: HTMLElement,
  props: ForgotPasswordPageProps
) {
  const root = createRoot(container);
  root.render(<ForgotPasswordPage {...props} />);
}

declare global {
  interface Window {
    mountBshLoginPage?: typeof mountBshLoginPage;
    mountBshForgotPasswordPage?: typeof mountBshForgotPasswordPage;
  }
}

window.mountBshLoginPage = mountBshLoginPage;
window.mountBshForgotPasswordPage = mountBshForgotPasswordPage;
