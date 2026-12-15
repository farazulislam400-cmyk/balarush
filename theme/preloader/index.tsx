import React, { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { LoadingScreen } from './LoadingScreen';

interface MountOptions {
  container: HTMLElement;
  logoUrl: string;
  onComplete: () => void;
}

const LoadingApp: React.FC<{ logoUrl: string; onComplete: () => void }> = ({
  logoUrl,
  onComplete,
}) => {
  const [isLoaded, setIsLoaded] = useState<boolean>(() => document.readyState === 'complete');
  const [progressHint, setProgressHint] = useState<number>(() => {
    if (document.readyState === 'complete') return 90;
    if (document.readyState === 'interactive') return 55;
    return 18;
  });

  useEffect(() => {
    const updateProgressFromDoc = () => {
      if (document.readyState === 'complete') {
        setProgressHint(90);
        setIsLoaded(true);
        return;
      }
      if (document.readyState === 'interactive') {
        setProgressHint((prev) => Math.max(prev, 64));
      }
    };

    const onDomReady = () => setProgressHint((prev) => Math.max(prev, 72));
    const onLoad = () => {
      setProgressHint(90);
      setIsLoaded(true);
    };

    if (document.readyState !== 'complete') {
      document.addEventListener('readystatechange', updateProgressFromDoc);
      document.addEventListener('DOMContentLoaded', onDomReady, { once: true });
      window.addEventListener('load', onLoad, { once: true });
    } else {
      onLoad();
    }

    // Safety cap in case an external stylesheet/CDN font hangs offline
    const safetyTimer = window.setTimeout(() => {
      setProgressHint(90);
      setIsLoaded(true);
    }, 5200);

    return () => {
      document.removeEventListener('readystatechange', updateProgressFromDoc);
      document.removeEventListener('DOMContentLoaded', onDomReady);
      window.removeEventListener('load', onLoad);
      window.clearTimeout(safetyTimer);
    };
  }, []);

  return (
    <LoadingScreen
      logoUrl={logoUrl}
      isLoaded={isLoaded}
      progressHint={progressHint}
      onExited={onComplete}
    />
  );
};

export function mountBshLoadingScreen(opts: MountOptions) {
  const root = createRoot(opts.container);
  const cleanup = () => {
    try {
      root.unmount();
    } catch {}
    opts.onComplete();
  };
  root.render(<LoadingApp logoUrl={opts.logoUrl} onComplete={cleanup} />);
  return cleanup;
}

declare global {
  interface Window {
    mountBshLoadingScreen?: typeof mountBshLoadingScreen;
  }
}

window.mountBshLoadingScreen = mountBshLoadingScreen;
