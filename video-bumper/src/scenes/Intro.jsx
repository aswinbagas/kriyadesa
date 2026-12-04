import {
  AbsoluteFill,
  useCurrentFrame,
  useVideoConfig,
  interpolate,
  spring,
  Img,
  staticFile,
} from "remotion";
import { C, FONT, shadow } from "../theme";

/*
 * INTRO: Cinematic opening — potter's hands → KriyaDesa UI
 * 300 frames (10s) — relaxed tempo
 */

const PotteryWheel = ({ progress, scale = 1 }) => {
  const rotation = progress * 720;
  return (
    <div
      style={{
        position: "absolute",
        width: 420 * scale,
        height: 420 * scale,
        borderRadius: "50%",
        border: `3px solid ${C.border}`,
        transform: `rotate(${rotation}deg)`,
        opacity: 0.4,
      }}
    >
      {Array.from({ length: 8 }).map((_, i) => (
        <div
          key={i}
          style={{
            position: "absolute",
            top: "50%",
            left: "50%",
            width: "50%",
            height: 2,
            background: C.border,
            transformOrigin: "0 50%",
            transform: `rotate(${i * 45}deg)`,
          }}
        />
      ))}
      <div
        style={{
          position: "absolute",
          top: "50%",
          left: "50%",
          width: 60 * scale,
          height: 60 * scale,
          borderRadius: "50%",
          background: C.primaryLight,
          opacity: 0.3,
          transform: "translate(-50%, -50%)",
        }}
      />
    </div>
  );
};

const PotterHands = ({ frame }) => {
  const wobble = Math.sin(frame / 10) * 3;
  const press = Math.sin(frame / 16) * 5;
  return (
    <svg width="320" height="260" viewBox="0 0 320 260" fill="none">
      <g transform={`translate(${-press}, ${wobble})`}>
        <path
          d="M60 180 C40 160 30 130 35 100 C38 80 50 70 65 75 C72 50 90 45 100 55 C105 40 120 38 128 50 C135 35 150 38 152 55 L155 100 C160 130 150 160 130 180 Z"
          fill={C.primaryDark}
          opacity={0.7}
        />
        <ellipse cx="65" cy="72" rx="8" ry="12" fill={C.primaryDark} opacity={0.6} />
        <ellipse cx="100" cy="52" rx="7" ry="14" fill={C.primaryDark} opacity={0.6} />
        <ellipse cx="128" cy="47" rx="7" ry="13" fill={C.primaryDark} opacity={0.6} />
        <ellipse cx="152" cy="52" rx="7" ry="12" fill={C.primaryDark} opacity={0.6} />
      </g>
      <g transform={`translate(${press}, ${-wobble})`}>
        <path
          d="M260 180 C280 160 290 130 285 100 C282 80 270 70 255 75 C248 50 230 45 220 55 C215 40 200 38 198 55 L195 100 C190 130 200 160 220 180 Z"
          fill={C.primaryDark}
          opacity={0.7}
        />
        <ellipse cx="255" cy="72" rx="8" ry="12" fill={C.primaryDark} opacity={0.6} />
        <ellipse cx="220" cy="52" rx="7" ry="14" fill={C.primaryDark} opacity={0.6} />
        <ellipse cx="198" cy="47" rx="7" ry="13" fill={C.primaryDark} opacity={0.6} />
        <ellipse cx="195" cy="52" rx="7" ry="12" fill={C.primaryDark} opacity={0.6} />
      </g>
    </svg>
  );
};

const ClayForm = ({ frame }) => {
  // Slower clay forming
  const height = interpolate(frame, [0, 120], [40, 120], { extrapolateRight: "clamp" });
  const topWidth = interpolate(frame, [30, 140], [50, 80], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
  const neckWidth = interpolate(frame, [60, 160], [50, 45], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
  const wobble = Math.sin(frame / 6) * 2;

  return (
    <svg width="200" height="200" viewBox="0 0 200 200" fill="none">
      <defs>
        <linearGradient id="clayGrad" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stopColor={C.primary} />
          <stop offset="100%" stopColor={C.primaryDark} />
        </linearGradient>
      </defs>
      <path
        d={`M${100 - topWidth / 2 + wobble} ${180 - height} Q${100 - neckWidth / 2} ${180 - height * 0.5} ${100 - 50} 180 L${100 + 50} 180 Q${100 + neckWidth / 2} ${180 - height * 0.5} ${100 + topWidth / 2 + wobble} ${180 - height} Z`}
        fill="url(#clayGrad)"
        opacity={0.9}
      />
      <ellipse cx={100 + wobble} cy={180 - height} rx={topWidth / 2} ry={8} fill={C.primaryLight} opacity={0.7} />
      <ellipse cx="100" cy="182" rx="52" ry="10" fill={C.primaryDark} opacity={0.5} />
    </svg>
  );
};

const ClayParticles = ({ frame }) => {
  const particles = Array.from({ length: 16 }).map((_, i) => {
    const angle = (i / 16) * Math.PI * 2 + frame * 0.05;
    const radius = 100 + Math.sin(frame / 14 + i) * 25;
    const size = 4 + Math.sin(i * 3) * 3;
    const x = 160 + Math.cos(angle) * radius;
    const y = 130 + Math.sin(angle) * radius * 0.4;
    const opacity = interpolate(Math.sin(frame / 12 + i * 2), [-1, 1], [0.1, 0.5]);
    return { x, y, size, opacity };
  });

  return (
    <>
      {particles.map((p, i) => (
        <div
          key={i}
          style={{
            position: "absolute",
            left: p.x,
            top: p.y,
            width: p.size,
            height: p.size,
            borderRadius: "50%",
            background: i % 3 === 0 ? C.primaryLight : C.primary,
            opacity: p.opacity,
          }}
        />
      ))}
    </>
  );
};

const HomepageMockup = ({ frame, fps, enterFrame }) => {
  const relFrame = Math.max(0, frame - enterFrame);
  const scale = spring({ frame: relFrame, fps, config: { damping: 14, stiffness: 40 } });
  const opacity = interpolate(relFrame, [0, 25], [0, 1], { extrapolateRight: "clamp" });

  return (
    <div
      style={{
        opacity,
        transform: `scale(${interpolate(scale, [0, 1], [0.7, 1])})`,
        width: 800,
        height: 500,
        borderRadius: 20,
        background: C.bg,
        border: `2px solid ${C.border}`,
        boxShadow: `0 24px 80px rgba(38,33,29,0.15)`,
        overflow: "hidden",
        position: "relative",
      }}
    >
      <div
        style={{
          height: 50,
          background: C.surface,
          borderBottom: `1px solid ${C.border}`,
          display: "flex",
          alignItems: "center",
          padding: "0 20px",
          gap: 12,
        }}
      >
        <div style={{ width: 30, height: 30, borderRadius: 8, background: C.primary, opacity: 0.8 }} />
        <div style={{ fontSize: 16, fontWeight: 700, color: C.text, fontFamily: FONT }}>
          Kriya<span style={{ color: C.primary }}>Desa</span>
        </div>
        <div style={{ flex: 1 }} />
        {["Katalog", "Sanggar", "Keranjang"].map((t, i) => (
          <div key={i} style={{ fontSize: 12, color: C.textSec, fontFamily: FONT, fontWeight: 500 }}>{t}</div>
        ))}
      </div>

      <div
        style={{
          height: 140,
          background: `linear-gradient(135deg, ${C.primary}20, ${C.primaryDark}15)`,
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          flexDirection: "column",
          gap: 8,
        }}
      >
        <div style={{ fontSize: 22, fontWeight: 800, color: C.text, fontFamily: FONT }}>
          Sentra Gerabah BUMDes
        </div>
        <div style={{ fontSize: 13, color: C.textSec, fontFamily: FONT }}>
          1 BUMDes — Banyak Lapak — Khusus Gerabah
        </div>
      </div>

      <div style={{ display: "flex", gap: 12, padding: 16, flexWrap: "wrap" }}>
        {Array.from({ length: 6 }).map((_, i) => {
          const cardDelay = enterFrame + 40 + i * 8;
          const cardRel = Math.max(0, frame - cardDelay);
          const cardOp = interpolate(cardRel, [0, 15], [0, 1], { extrapolateRight: "clamp" });
          const cardY = interpolate(cardRel, [0, 15], [20, 0], { extrapolateRight: "clamp" });
          return (
            <div
              key={i}
              style={{
                opacity: cardOp,
                transform: `translateY(${cardY}px)`,
                width: 115,
                height: 100,
                borderRadius: 10,
                background: C.surface,
                border: `1px solid ${C.border}`,
                overflow: "hidden",
              }}
            >
              <div style={{ height: 60, background: `linear-gradient(${120 + i * 20}deg, ${C.primary}25, ${C.primaryLight}20)` }} />
              <div style={{ padding: 6 }}>
                <div style={{ width: "70%", height: 6, borderRadius: 3, background: C.border }} />
                <div style={{ width: "50%", height: 5, borderRadius: 3, background: C.primary, opacity: 0.4, marginTop: 4 }} />
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
};

export const IntroScene = () => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();

  // Phase 1: Potter's hands + clay (0–170) — longer breathing room
  const handsOpacity = interpolate(frame, [0, 25, 140, 190], [0, 1, 1, 0], { extrapolateRight: "clamp" });
  const handsScale = interpolate(frame, [0, 25], [0.9, 1], { extrapolateRight: "clamp" });
  const wheelProgress = frame / 300;

  // Phase 2: Transition wipe (160–210)
  const wipeProgress = interpolate(frame, [160, 215], [0, 1], {
    extrapolateLeft: "clamp",
    extrapolateRight: "clamp",
  });

  // Phase 3: Homepage mockup (190–300)
  const mockupPhase = frame >= 185;

  // Title — slower fade
  const titleOp = interpolate(frame, [25, 55], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
  const titleY = interpolate(frame, [25, 55], [30, 0], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
  const subOp = interpolate(frame, [55, 85], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });

  return (
    <AbsoluteFill style={{ backgroundColor: C.bg, fontFamily: FONT, overflow: "hidden" }}>
      {/* Background spinning wheel */}
      <div
        style={{
          position: "absolute",
          left: "50%",
          top: "50%",
          transform: "translate(-50%, -50%)",
          opacity: interpolate(frame, [0, 30, 140, 190], [0, 0.3, 0.3, 0]),
        }}
      >
        <PotteryWheel progress={wheelProgress} scale={1.2} />
      </div>

      <div style={{ opacity: handsOpacity }}>
        <ClayParticles frame={frame} />
      </div>

      {/* Potter's hands with clay */}
      <div
        style={{
          position: "absolute",
          left: "50%",
          top: "42%",
          transform: `translate(-50%, -50%) scale(${handsScale})`,
          opacity: handsOpacity,
        }}
      >
        <ClayForm frame={frame} />
        <div style={{ position: "absolute", top: -30, left: "50%", transform: "translateX(-50%)" }}>
          <PotterHands frame={frame} />
        </div>
      </div>

      {/* Title overlay */}
      <div
        style={{
          position: "absolute",
          bottom: 220,
          width: "100%",
          textAlign: "center",
          opacity: titleOp * handsOpacity,
          transform: `translateY(${titleY}px)`,
        }}
      >
        <div style={{ fontSize: 56, fontWeight: 800, color: C.text, letterSpacing: -1 }}>
          Dari Tangan <span style={{ color: C.primary }}>Pengrajin</span>
        </div>
      </div>
      <div
        style={{
          position: "absolute",
          bottom: 165,
          width: "100%",
          textAlign: "center",
          opacity: subOp * handsOpacity,
        }}
      >
        <div style={{ fontSize: 26, fontWeight: 500, color: C.textSec, letterSpacing: 3, textTransform: "uppercase" }}>
          Langsung ke Rumah Anda
        </div>
      </div>

      {/* Circular wipe */}
      <div
        style={{
          position: "absolute",
          left: "50%",
          top: "50%",
          width: wipeProgress * 3000,
          height: wipeProgress * 3000,
          borderRadius: "50%",
          background: C.bg,
          transform: "translate(-50%, -50%)",
          opacity: wipeProgress > 0 && wipeProgress < 1 ? 1 : 0,
          zIndex: 10,
        }}
      />

      {/* Homepage mockup */}
      {mockupPhase && (
        <div style={{ position: "absolute", left: "50%", top: "50%", transform: "translate(-50%, -50%)", zIndex: 15 }}>
          <HomepageMockup frame={frame} fps={fps} enterFrame={195} />
        </div>
      )}

      {/* Decorative stripes */}
      <div style={{ position: "absolute", top: 0, left: 0, width: "100%", height: 5, background: `linear-gradient(90deg, transparent, ${C.primary}, transparent)`, opacity: 0.6 }} />
      <div style={{ position: "absolute", bottom: 0, left: 0, width: "100%", height: 5, background: `linear-gradient(90deg, transparent, ${C.primary}, transparent)`, opacity: 0.6 }} />
    </AbsoluteFill>
  );
};
