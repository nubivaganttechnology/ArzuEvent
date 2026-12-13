import React, { useEffect, useRef } from 'react';

/**
 * Scene-aware subtle celebration particle overlay:
 * - 'pyro':     Cold-pyro ground sparklers & gentle sky bursts (fits Scene 1 outdoor pataka palace)
 * - 'petals':   Slow-drifting marigold & rose petals (fits Indian baraat band party)
 * - 'confetti': Subtle falling golden party shimmer (fits indoor concert/gala dancefloor)
 * - 'none':     Clean photograph with zero particle overlay (fits corporate/summit scenes)
 */
export default function CelebrationCanvas({ mode = 'none' }) {
  const canvasRef = useRef(null);

  useEffect(() => {
    const canvas = canvasRef.current;
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    if (mode === 'none') {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      return;
    }

    let animId;
    const resize = () => {
      const parent = canvas.parentElement;
      if (!parent) return;
      canvas.width = parent.clientWidth;
      canvas.height = parent.clientHeight;
    };
    resize();
    window.addEventListener('resize', resize);

    const fireworkColors = ['#93C5FD', '#60A5FA', '#38BDF8', '#DBEAFE'];
    const petalColors = ['#60A5FA', '#3B82F6', '#93C5FD', '#E0F2FE'];
    const confettiColors = ['#DBEAFE', '#93C5FD', '#60A5FA', '#F0F9FF'];

    const sparks = [];
    const bursts = [];

    const floatingItems =
      mode === 'petals' || mode === 'confetti'
        ? Array.from({ length: mode === 'petals' ? 28 : 34 }, () => {
            const palette = mode === 'petals' ? petalColors : confettiColors;
            return {
              x: Math.random() * (canvas.width || 1200),
              y: Math.random() * (canvas.height || 700),
              vx: (Math.random() - 0.5) * 0.55,
              vy: mode === 'petals' ? 0.55 + Math.random() * 0.75 : 0.45 + Math.random() * 0.85,
              size: mode === 'petals' ? 4 + Math.random() * 4 : 2.5 + Math.random() * 3,
              rot: Math.random() * Math.PI * 2,
              vRot: (Math.random() - 0.5) * 0.05,
              color: palette[Math.floor(Math.random() * palette.length)],
              alpha: mode === 'petals' ? 0.68 : 0.62
            };
          })
        : [];

    let frame = 0;

    const spawnPyroFountain = (originX, originY) => {
      for (let i = 0; i < 2; i++) {
        const angle = -Math.PI / 2 + (Math.random() - 0.5) * 0.35;
        const speed = 3.0 + Math.random() * 3.8;
        sparks.push({
          x: originX + (Math.random() - 0.5) * 10,
          y: originY,
          vx: Math.cos(angle) * speed,
          vy: Math.sin(angle) * speed,
          life: 1,
          decay: 0.018 + Math.random() * 0.015,
          size: 1.4 + Math.random() * 1.8,
          color: Math.random() > 0.35 ? '#93C5FD' : '#3B82F6'
        });
      }
    };

    const spawnFireworkBurst = () => {
      const bx = canvas.width * (0.18 + Math.random() * 0.64);
      const by = canvas.height * (0.1 + Math.random() * 0.22);
      const col = fireworkColors[Math.floor(Math.random() * fireworkColors.length)];
      for (let i = 0; i < 20; i++) {
        const angle = (Math.PI * 2 * i) / 20 + Math.random() * 0.15;
        const speed = 1.2 + Math.random() * 2.4;
        bursts.push({
          x: bx,
          y: by,
          vx: Math.cos(angle) * speed,
          vy: Math.sin(angle) * speed,
          life: 1,
          decay: 0.02 + Math.random() * 0.01,
          size: 1.6 + Math.random() * 1.4,
          color: col
        });
      }
    };

    const loop = () => {
      frame++;
      ctx.clearRect(0, 0, canvas.width, canvas.height);

      if (mode === 'pyro') {
        if (canvas.width > 500 && frame % 2 === 0) {
          spawnPyroFountain(canvas.width * 0.18, canvas.height * 0.96);
          spawnPyroFountain(canvas.width * 0.82, canvas.height * 0.96);
        }
        if (frame % 120 === 25) {
          spawnFireworkBurst();
        }

        for (let i = sparks.length - 1; i >= 0; i--) {
          const s = sparks[i];
          s.x += s.vx;
          s.y += s.vy;
          s.vy += 0.07;
          s.life -= s.decay;
          if (s.life <= 0) {
            sparks.splice(i, 1);
            continue;
          }
          ctx.globalAlpha = s.life * 0.85;
          ctx.fillStyle = s.color;
          ctx.beginPath();
          ctx.arc(s.x, s.y, s.size, 0, Math.PI * 2);
          ctx.fill();
        }

        for (let i = bursts.length - 1; i >= 0; i--) {
          const b = bursts[i];
          b.x += b.vx;
          b.y += b.vy;
          b.vy += 0.025;
          b.vx *= 0.985;
          b.life -= b.decay;
          if (b.life <= 0) {
            bursts.splice(i, 1);
            continue;
          }
          ctx.globalAlpha = b.life * 0.8;
          ctx.fillStyle = b.color;
          ctx.beginPath();
          ctx.arc(b.x, b.y, b.size, 0, Math.PI * 2);
          ctx.fill();
        }
      }

      if (mode === 'petals' || mode === 'confetti') {
        floatingItems.forEach((item) => {
          item.x += item.vx + Math.sin(frame * 0.02 + item.rot) * 0.3;
          item.y += item.vy;
          item.rot += item.vRot;
          if (item.y > canvas.height + 12) {
            item.y = -12;
            item.x = Math.random() * canvas.width;
          }
          ctx.save();
          ctx.globalAlpha = item.alpha;
          ctx.translate(item.x, item.y);
          ctx.rotate(item.rot);
          ctx.fillStyle = item.color;
          if (mode === 'petals') {
            ctx.beginPath();
            ctx.ellipse(0, 0, item.size * 0.7, item.size * 0.4, 0, 0, Math.PI * 2);
            ctx.fill();
          } else {
            ctx.fillRect(-item.size / 2, -item.size / 4, item.size, item.size * 0.55);
          }
          ctx.restore();
        });
      }

      ctx.globalAlpha = 1;
      animId = requestAnimationFrame(loop);
    };

    animId = requestAnimationFrame(loop);

    return () => {
      cancelAnimationFrame(animId);
      window.removeEventListener('resize', resize);
    };
  }, [mode]);

  if (mode === 'none') return null;

  return (
    <canvas
      ref={canvasRef}
      aria-hidden="true"
      className="absolute inset-0 w-full h-full pointer-events-none z-[2]"
    />
  );
}
