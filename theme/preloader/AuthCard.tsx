import React from 'react';
import { motion, useReducedMotion } from 'framer-motion';

export interface AuthCardProps {
  ariaLabel: string;
  entryReady: boolean;
  children: React.ReactNode;
}

export const AuthCard: React.FC<AuthCardProps> = ({
  ariaLabel,
  entryReady,
  children,
}) => {
  const prefersReducedMotion = !!useReducedMotion();

  return (
    <motion.section
      className="bsh-login-card"
      aria-label={ariaLabel}
      initial={prefersReducedMotion ? { opacity: 0 } : { opacity: 0, y: 16 }}
      animate={
        entryReady
          ? {
              opacity: 1,
              y: 0,
              transition: {
                delay: prefersReducedMotion ? 0 : 0.16,
                duration: 0.42,
                ease: [0.22, 1, 0.36, 1],
              },
            }
          : undefined
      }
    >
      <div className="bsh-card-accent-bar" aria-hidden="true" />
      {children}
    </motion.section>
  );
};

export default AuthCard;
