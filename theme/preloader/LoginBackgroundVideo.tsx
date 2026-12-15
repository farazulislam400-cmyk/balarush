import React, { useEffect, useRef, useState } from 'react';
import { useReducedMotion } from 'framer-motion';
import { LOGIN_BG_VIDEO_URL } from './loginConfig';

export const LoginBackgroundVideo: React.FC = React.memo(function LoginBackgroundVideo() {
  const prefersReducedMotion = !!useReducedMotion();
  const videoRef = useRef<HTMLVideoElement | null>(null);

  const [videoReady, setVideoReady] = useState<boolean>(false);
  const [videoFailed, setVideoFailed] = useState<boolean>(false);

  // 8-second load timeout -> silently remain on gradient fallback
  useEffect(() => {
    if (prefersReducedMotion || videoReady || videoFailed) return;
    const timeout = window.setTimeout(() => {
      setVideoFailed(true);
    }, 8000);
    return () => window.clearTimeout(timeout);
  }, [prefersReducedMotion, videoReady, videoFailed]);

  // Pause when browser tab is hidden, resume when visible
  useEffect(() => {
    if (prefersReducedMotion || videoFailed) return;
    const handleVisibility = () => {
      const el = videoRef.current;
      if (!el) return;
      if (document.hidden) {
        el.pause();
      } else {
        el.play().catch(() => {});
      }
    };
    document.addEventListener('visibilitychange', handleVisibility);
    return () => document.removeEventListener('visibilitychange', handleVisibility);
  }, [prefersReducedMotion, videoFailed]);

  return (
    <div className="bsh-bg-stage" aria-hidden="true">
      {/* Warm crimson fallback gradient (#3A0A12 -> #1F0508) */}
      <div className="bsh-bg-fallback" />

      {/* Full-viewport remote video (static GPU layer, no scale/zoom, disabled on reduced motion) */}
      {!prefersReducedMotion && !videoFailed && (
        <video
          ref={videoRef}
          className="bsh-bg-video"
          src={LOGIN_BG_VIDEO_URL}
          autoPlay
          muted
          loop
          playsInline
          preload="metadata"
          style={{
            opacity: videoReady ? 1 : 0,
            transition: 'opacity 0.8s ease-out',
            transform: 'translateZ(0)',
          }}
          onCanPlay={() => setVideoReady(true)}
          onError={() => setVideoFailed(true)}
        />
      )}

      {/* Single combined static overlay div (directional scrim + left red glow + vignette/bottom black fade) */}
      <div className="bsh-bg-overlay" />
    </div>
  );
});

export default LoginBackgroundVideo;
