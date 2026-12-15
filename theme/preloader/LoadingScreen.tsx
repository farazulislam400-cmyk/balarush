import React, { useEffect, useMemo, useRef, useState } from 'react';
import {
  AnimatePresence,
  animate,
  motion,
  useMotionValue,
  useMotionValueEvent,
  useReducedMotion,
} from 'framer-motion';

export interface LoadingScreenProps {
  logoUrl: string;
  isLoaded: boolean;
  progressHint?: number;
  minDisplayMs?: number;
  onExited?: () => void;
}

const BRAND_NAME = 'BALARUS SPARES HOUSE';
const SUBTITLE_TEXT = 'SINCE 1996 \u2022 TRACTOR & SPARE PARTS';
const STATUS_MESSAGES = [
  'Loading inventory\u2026',
  'Syncing products\u2026',
  'Preparing POS\u2026',
];

const GRAIN_SVG_URI =
  "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='96' height='96' viewBox='0 0 96 96'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.8' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='96' height='96' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E\")";

const CornerLaurelOrnament: React.FC = () => (
  <svg viewBox="0 0 220 220" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <circle cx="110" cy="110" r="96" stroke="#B8924A" strokeWidth="1.2" strokeDasharray="5 7" />
    <circle cx="110" cy="110" r="76" stroke="#B8924A" strokeWidth="1" />
    <path
      d="M110 14C132 32 142 54 142 74M110 14C88 32 78 54 78 74M14 110C32 88 54 78 74 78M14 110C32 132 54 142 74 142M206 110C188 88 166 78 146 78M206 110C188 132 166 142 146 142M110 206C132 188 142 166 142 146M110 206C88 188 78 166 78 146"
      stroke="#B8924A"
      strokeWidth="1.25"
      strokeLinecap="round"
    />
    <path
      d="M110 26L114 36L110 44L106 36Z M110 194L114 184L110 176L106 184Z M26 110L36 114L44 110L36 106Z M194 110L184 114L176 110L184 106Z"
      stroke="#B8924A"
      strokeWidth="1.1"
    />
  </svg>
);

export const LoadingScreen: React.FC<LoadingScreenProps> = ({
  logoUrl,
  isLoaded,
  onExited,
}) => {
  const prefersReducedMotion = !!useReducedMotion();
  const percentRef = useRef<HTMLSpanElement | null>(null);
  const progressControlsRef = useRef<{ stop: () => void } | null>(null);

  // Start cleanly at 1% (0.01) so bar visibly climbs 1 -> 100 without React re-renders
  const progressScale = useMotionValue(0.01);

  const [barReachedReadyCap, setBarReachedReadyCap] = useState<boolean>(false);
  const [phase, setPhase] = useState<'loading' | 'completing' | 'exiting'>('loading');
  const [visible, setVisible] = useState<boolean>(true);
  const [statusIdx, setStatusIdx] = useState<number>(0);

  // Sync percentage text via ref at 60fps with ZERO React re-renders
  useMotionValueEvent(progressScale, 'change', (latest) => {
    const pct = Math.min(100, Math.max(1, Math.round(latest * 100)));
    if (percentRef.current) {
      percentRef.current.textContent = `${pct}%`;
    }
    if (pct >= 34 && pct < 68) {
      setStatusIdx((prev) => (prev === 1 ? prev : 1));
    } else if (pct >= 68) {
      setStatusIdx((prev) => (prev === 2 ? prev : 2));
    }
  });

  // Bar appears at 1.4s starting from 1%, glides smoothly 1% -> 90% over ~2.6s
  useEffect(() => {
    if (phase !== 'loading') return;

    const startDelayMs = prefersReducedMotion ? 150 : 1400;
    const sweepDurationSec = prefersReducedMotion ? 1.4 : 2.6;

    const delayTimer = window.setTimeout(() => {
      progressControlsRef.current = animate(progressScale, 0.9, {
        duration: sweepDurationSec,
        ease: [0.25, 0.46, 0.45, 0.94],
        onComplete: () => {
          setBarReachedReadyCap(true);
        },
      });
    }, startDelayMs);

    return () => {
      window.clearTimeout(delayTimer);
      progressControlsRef.current?.stop();
    };
  }, [phase, prefersReducedMotion, progressScale]);

  // Only advance to 100% & exit AFTER 1->90 sweep AND page load finish
  useEffect(() => {
    if (!isLoaded || !barReachedReadyCap || phase !== 'loading') return;

    setPhase('completing');
    setStatusIdx(2);
    progressControlsRef.current?.stop();
    progressControlsRef.current = animate(progressScale, 1, {
      duration: prefersReducedMotion ? 0.16 : 0.42,
      ease: [0.22, 1, 0.36, 1],
    });
  }, [barReachedReadyCap, isLoaded, phase, prefersReducedMotion, progressScale]);

  // After 100% + gold ring quick turn + logo pulse -> smoothly blur/fade away
  useEffect(() => {
    if (phase !== 'completing') return;
    const delay = prefersReducedMotion ? 200 : 480;
    const t = window.setTimeout(() => {
      setPhase('exiting');
      setVisible(false);
    }, delay);
    return () => window.clearTimeout(t);
  }, [phase, prefersReducedMotion]);

  const letters = useMemo(() => Array.from(BRAND_NAME), []);

  const brandContainerVariants = useMemo(
    () => ({
      hidden: { opacity: prefersReducedMotion ? 0 : 1 },
      visible: {
        opacity: 1,
        transition: prefersReducedMotion
          ? { duration: 0.4, ease: 'easeOut' }
          : { staggerChildren: 0.032, delayChildren: 0.78 },
      },
    }),
    [prefersReducedMotion]
  );

  const letterVariants = useMemo(
    () => ({
      hidden: prefersReducedMotion ? { opacity: 0 } : { opacity: 0, y: 8 },
      visible: prefersReducedMotion
        ? { opacity: 1, transition: { duration: 0.3 } }
        : {
            opacity: 1,
            y: 0,
            transition: { duration: 0.32, ease: [0.22, 1, 0.36, 1] },
          },
    }),
    [prefersReducedMotion]
  );

  return (
    <AnimatePresence onExitComplete={onExited}>
      {visible && (
        <motion.div
          key="bsh-heritage-splash"
          className="bsh-heritage-root"
          role="status"
          aria-live="polite"
          aria-label="Loading Balarus Spares House"
          initial={{ opacity: 0 }}
          animate={{ opacity: 1, transition: { duration: 0.24, ease: 'easeOut' } }}
          exit={{
            opacity: 0,
            transition: { duration: prefersReducedMotion ? 0.24 : 0.5, ease: [0.22, 1, 0.36, 1] },
          }}
        >
          {/* Soft warm parchment grain overlay (~0.04 opacity) */}
          <div
            className="bsh-grain-layer"
            style={{ backgroundImage: GRAIN_SVG_URI }}
            aria-hidden="true"
          />

          {/* Two opposite faint antique-gold laurel/gear corner ornaments */}
          {!prefersReducedMotion ? (
            <>
              <motion.div
                className="bsh-corner-ornament bsh-corner-tl"
                initial={{ opacity: 0, rotate: 0 }}
                animate={{
                  opacity: 0.06,
                  rotate: 360,
                  transition: {
                    opacity: { duration: 0.6 },
                    rotate: { duration: 52, ease: 'linear', repeat: Infinity },
                  },
                }}
                aria-hidden="true"
              >
                <CornerLaurelOrnament />
              </motion.div>
              <motion.div
                className="bsh-corner-ornament bsh-corner-br"
                initial={{ opacity: 0, rotate: 0 }}
                animate={{
                  opacity: 0.06,
                  rotate: -360,
                  transition: {
                    opacity: { duration: 0.6 },
                    rotate: { duration: 58, ease: 'linear', repeat: Infinity },
                  },
                }}
                aria-hidden="true"
              >
                <CornerLaurelOrnament />
              </motion.div>
            </>
          ) : (
            <>
              <div className="bsh-corner-ornament bsh-corner-tl" style={{ opacity: 0.05 }} aria-hidden="true">
                <CornerLaurelOrnament />
              </div>
              <div className="bsh-corner-ornament bsh-corner-br" style={{ opacity: 0.05 }} aria-hidden="true">
                <CornerLaurelOrnament />
              </div>
            </>
          )}

          {/* Main center heritage stage */}
          <div className="bsh-heritage-stage">
            {/* Seal & Orbit Rings */}
            <div className="bsh-seal-wrapper">
              {/* Gentle crimson glow behind logo */}
              <motion.div
                className="bsh-crimson-halo"
                initial={{ opacity: 0, scale: 0.84 }}
                animate={
                  prefersReducedMotion
                    ? { opacity: 0.65, scale: 1, transition: { duration: 0.45 } }
                    : phase === 'completing'
                    ? { opacity: 0.9, scale: 1.08, transition: { duration: 0.35 } }
                    : {
                        opacity: [0, 0.92, 0.66, 0.9, 0.66],
                        scale: [0.86, 1.1, 1, 1.06, 1],
                        transition: {
                          delay: 0.2,
                          duration: 4.2,
                          times: [0, 0.16, 0.34, 0.67, 1],
                          repeat: Infinity,
                          ease: 'easeInOut',
                        },
                      }
                }
                aria-hidden="true"
              />

              {/* Warm contact shadow beneath logo */}
              <motion.div
                className="bsh-warm-shadow"
                initial={{ opacity: 0, scale: 0.72 }}
                animate={{
                  opacity: 0.52,
                  scale: 1,
                  transition: { delay: 0.22, duration: 0.5, ease: 'easeOut' },
                }}
                aria-hidden="true"
              />

              {/* Solid antique-gold circular ring (draws itself at 0.4s, rotates slowly, quick +360 turn on exit) */}
              <motion.div
                className="bsh-gold-ring-turn"
                initial={{ rotate: 0 }}
                animate={
                  !prefersReducedMotion && phase === 'completing'
                    ? { rotate: 360, transition: { duration: 0.44, ease: [0.22, 1, 0.36, 1] } }
                    : { rotate: 0 }
                }
                aria-hidden="true"
              >
                <motion.svg
                  className="bsh-gold-ring-svg"
                  viewBox="0 0 200 200"
                  fill="none"
                  xmlns="http://www.w3.org/2000/svg"
                  initial={{ rotate: -90 }}
                  animate={
                    prefersReducedMotion
                      ? { rotate: -90 }
                      : {
                          rotate: 270,
                          transition: {
                            delay: 0.85,
                            duration: 22,
                            ease: 'linear',
                            repeat: Infinity,
                          },
                        }
                  }
                >
                  <motion.circle
                    cx="100"
                    cy="100"
                    r="94"
                    stroke="#B8924A"
                    strokeWidth="1.4"
                    strokeLinecap="round"
                    strokeDasharray="590.62"
                    initial={prefersReducedMotion ? { strokeDashoffset: 0, opacity: 0.85 } : { strokeDashoffset: 590.62, opacity: 0 }}
                    animate={{
                      strokeDashoffset: 0,
                      opacity: 0.9,
                      transition: prefersReducedMotion
                        ? { duration: 0.4 }
                        : {
                            strokeDashoffset: { delay: 0.4, duration: 0.85, ease: 'easeInOut' },
                            opacity: { delay: 0.4, duration: 0.2 },
                          },
                    }}
                  />
                </motion.svg>
              </motion.div>

              {/* Second thinner dotted gold ring rotating opposite */}
              <motion.svg
                className="bsh-gold-dotted-svg"
                viewBox="0 0 200 200"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
                aria-hidden="true"
                initial={{ opacity: 0, rotate: 0 }}
                animate={
                  prefersReducedMotion
                    ? { opacity: 0.7 }
                    : {
                        opacity: 0.85,
                        rotate: -360,
                        transition: {
                          opacity: { delay: 0.55, duration: 0.45 },
                          rotate: { delay: 0.55, duration: 28, ease: 'linear', repeat: Infinity },
                        },
                      }
                }
              >
                <circle
                  cx="100"
                  cy="100"
                  r="86"
                  stroke="#D9C08A"
                  strokeWidth="1.15"
                  strokeDasharray="2 7"
                  strokeLinecap="round"
                />
              </motion.svg>

              {/* EXACT original logo element — GPU smooth scale + opacity (gentle blur on exit) */}
              <motion.div
                className="bsh-logo-holder"
                initial={
                  prefersReducedMotion
                    ? { opacity: 0 }
                    : { opacity: 0, scale: 0.85 }
                }
                animate={
                  prefersReducedMotion
                    ? { opacity: 1, transition: { duration: 0.4 } }
                    : phase === 'completing'
                    ? {
                        opacity: 1,
                        scale: [1, 1.045, 1],
                        transition: { duration: 0.4, ease: 'easeInOut' },
                      }
                    : {
                        opacity: 1,
                        scale: 1,
                        transition: {
                          delay: 0.2,
                          scale: { type: 'spring', stiffness: 155, damping: 20, mass: 0.9, delay: 0.2 },
                          opacity: { duration: 0.42, ease: 'easeOut', delay: 0.2 },
                        },
                      }
                }
                exit={
                  prefersReducedMotion
                    ? { opacity: 0, transition: { duration: 0.25 } }
                    : {
                        scale: 1.08,
                        opacity: 0,
                        filter: 'blur(5px)',
                        transition: { duration: 0.48, ease: [0.22, 1, 0.36, 1] },
                      }
                }
              >
                <img
                  src={logoUrl}
                  alt="Balarus Spares House"
                  className="bsh-exact-logo-img"
                  draggable={false}
                />
              </motion.div>
            </div>

            {/* Brand Name: "BALARUS SPARES HOUSE" in Crimson Cinzel with letter reveal + gold sheen */}
            <div className="bsh-title-shine-wrap">
              <motion.h1
                className="bsh-heritage-title"
                variants={brandContainerVariants}
                initial="hidden"
                animate="visible"
                aria-label={BRAND_NAME}
              >
                {letters.map((char, idx) => (
                  <motion.span
                    key={`${idx}-${char}`}
                    className="bsh-title-char"
                    variants={letterVariants}
                  >
                    {char === ' ' ? '\u00A0' : char}
                  </motion.span>
                ))}
              </motion.h1>

              {!prefersReducedMotion && (
                <motion.span
                  className="bsh-title-sheen"
                  initial={{ x: '-120%', opacity: 0 }}
                  animate={{
                    x: '140%',
                    opacity: [0, 0.85, 0],
                    transition: {
                      delay: 1.5,
                      duration: 0.85,
                      ease: 'easeInOut',
                    },
                  }}
                  aria-hidden="true"
                />
              )}
            </div>

            {/* Ornamental divider lines (——◆——) extending outward + subtitle */}
            <div className="bsh-ornament-row" aria-hidden="true">
              <motion.span
                className="bsh-ornament-line bsh-ornament-line-left"
                initial={{ scaleX: prefersReducedMotion ? 1 : 0, opacity: 0 }}
                animate={{
                  scaleX: 1,
                  opacity: 1,
                  transition: {
                    delay: prefersReducedMotion ? 0 : 1.18,
                    duration: prefersReducedMotion ? 0.35 : 0.55,
                    ease: [0.22, 1, 0.36, 1],
                  },
                }}
              />
              <motion.span
                className="bsh-ornament-diamond"
                initial={{ scale: prefersReducedMotion ? 1 : 0, opacity: 0 }}
                animate={{
                  scale: 1,
                  opacity: 1,
                  transition: {
                    delay: prefersReducedMotion ? 0 : 1.16,
                    duration: 0.32,
                    ease: 'easeOut',
                  },
                }}
              >
                &#9670;
              </motion.span>
              <motion.span
                className="bsh-ornament-line bsh-ornament-line-right"
                initial={{ scaleX: prefersReducedMotion ? 1 : 0, opacity: 0 }}
                animate={{
                  scaleX: 1,
                  opacity: 1,
                  transition: {
                    delay: prefersReducedMotion ? 0 : 1.18,
                    duration: prefersReducedMotion ? 0.35 : 0.55,
                    ease: [0.22, 1, 0.36, 1],
                  },
                }}
              />
            </div>

            {/* Subtitle animated via pure GPU transform + opacity (zero layout reflow!) */}
            <motion.p
              className="bsh-heritage-subtitle"
              initial={
                prefersReducedMotion
                  ? { opacity: 0 }
                  : { opacity: 0, scaleX: 1.1 }
              }
              animate={
                prefersReducedMotion
                  ? { opacity: 1, transition: { duration: 0.4 } }
                  : {
                      opacity: 1,
                      scaleX: 1,
                      transition: { delay: 1.2, duration: 0.55, ease: [0.22, 1, 0.36, 1] },
                    }
              }
            >
              {SUBTITLE_TEXT}
            </motion.p>

            {/* Progress track & status text hidden per user request while timing continues smoothly */}
            <div className="bsh-progress-block" style={{ display: 'none' }} aria-hidden="true">
              <span ref={percentRef} className="bsh-status-percent">1%</span>
            </div>
          </div>
        </motion.div>
      )}
    </AnimatePresence>
  );
};

export default LoadingScreen;
