import React, { useEffect, useState } from 'react';
import { motion, useReducedMotion } from 'framer-motion';
import { LoginBackgroundVideo } from './LoginBackgroundVideo';
import { AuthBrandBlock } from './AuthBrandBlock';

export interface AuthLayoutProps {
  logoUrl: string;
  version: string;
  children: (entryReady: boolean) => React.ReactNode;
}

export const AuthLayout: React.FC<AuthLayoutProps> = ({
  logoUrl,
  version,
  children,
}) => {
  const prefersReducedMotion = !!useReducedMotion();

  const [entryReady, setEntryReady] = useState<boolean>(
    () => !document.documentElement.classList.contains('bsh-preloading')
  );

  useEffect(() => {
    if (entryReady) return;
    const observer = new MutationObserver(() => {
      if (!document.documentElement.classList.contains('bsh-preloading')) {
        setEntryReady(true);
        observer.disconnect();
      }
    });
    observer.observe(document.documentElement, {
      attributes: true,
      attributeFilter: ['class'],
    });
    const safety = window.setTimeout(() => {
      setEntryReady(true);
      observer.disconnect();
    }, 5500);
    return () => {
      observer.disconnect();
      window.clearTimeout(safety);
    };
  }, [entryReady]);

  return (
    <div className="bsh-cine-viewport">
      <LoginBackgroundVideo />

      <motion.main
        className="bsh-cine-panel"
        initial={prefersReducedMotion ? { opacity: 0 } : { opacity: 0, x: -24 }}
        animate={
          entryReady
            ? {
                opacity: 1,
                x: 0,
                transition: { duration: prefersReducedMotion ? 0.3 : 0.45, ease: [0.22, 1, 0.36, 1] },
              }
            : undefined
        }
      >
        <AuthBrandBlock logoUrl={logoUrl} />

        {children(entryReady)}

        <motion.p
          className="bsh-cine-version"
          initial={{ opacity: 0 }}
          animate={
            entryReady
              ? { opacity: 1, transition: { delay: prefersReducedMotion ? 0 : 0.46, duration: 0.24 } }
              : undefined
          }
        >
          Version {version}
        </motion.p>
      </motion.main>

      <div className="bsh-cine-corner-stamp" aria-hidden="true">
        Balarus Spares House &bull; Since 1996
      </div>
    </div>
  );
};

export default AuthLayout;
