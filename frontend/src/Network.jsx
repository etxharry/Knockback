import { useEffect, useRef } from 'react';

// Drifting dots joined by faint lines. Still for people who prefer reduced motion.
export default function Network() {
  const ref = useRef(null);

  useEffect(() => {
    const canvas = ref.current;
    const ctx = canvas.getContext('2d');
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let dots = [];
    let frame;

    function draw() {
      const { width, height } = canvas;
      ctx.clearRect(0, 0, width, height);
      dots.forEach((a, i) => {
        if (!still) {
          a.x = (a.x + a.dx + width) % width;
          a.y = (a.y + a.dy + height) % height;
        }
        ctx.fillStyle = 'rgba(196, 181, 253, .6)';
        ctx.fillRect(a.x, a.y, 2, 2);
        for (const b of dots.slice(i + 1)) {
          const d = Math.hypot(a.x - b.x, a.y - b.y);
          if (d < 130) {
            ctx.strokeStyle = `rgba(124, 58, 237, ${0.35 * (1 - d / 130)})`;
            ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
          }
        }
      });
      if (!still) frame = requestAnimationFrame(draw);
    }

    function start() {
      cancelAnimationFrame(frame);
      canvas.width = window.innerWidth;
      canvas.height = window.innerHeight;
      const count = Math.min(90, Math.floor((canvas.width * canvas.height) / 16000));
      dots = Array.from({ length: count }, () => ({
        x: Math.random() * canvas.width, y: Math.random() * canvas.height,
        dx: (Math.random() - 0.5) * 0.3, dy: (Math.random() - 0.5) * 0.3,
      }));
      draw();
    }

    start();
    window.addEventListener('resize', start);
    return () => { cancelAnimationFrame(frame); window.removeEventListener('resize', start); };
  }, []);

  return <canvas ref={ref} className="network" aria-hidden="true" />;
}
