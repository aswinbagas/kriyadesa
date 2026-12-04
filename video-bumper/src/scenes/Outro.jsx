import {
  AbsoluteFill,
  useCurrentFrame,
  useVideoConfig,
  interpolate,
  spring,
  Img,
  staticFile,
} from "remotion";
import { C, FONT, shadow, shadowLg } from "../theme";

/*
 * SCENE 5: Outro — Logo Reveal + Tagline — 300 frames (10s)
 */

const UIFragment = ({ children, startX, startY, delay, frame, fps, size = 100 }) => {
  const relFrame = Math.max(0, frame - delay);

  const convergeStart = 70;
  const convergeEnd = 120;
  const converge = interpolate(relFrame, [0, convergeStart, convergeEnd], [0, 0, 1], { extrapolateRight: "clamp" });

  const x = interpolate(converge, [0, 1], [startX, 0]);
  const y = interpolate(converge, [0, 1], [startY, 0]);
  const scale = interpolate(converge, [0, 0.8, 1], [1, 1, 0]);
  const opacity = interpolate(relFrame, [0, 15, convergeEnd - 10, convergeEnd], [0, 0.8, 0.8, 0], { extrapolateRight: "clamp" });
  const rotation = interpolate(converge, [0, 1], [startX > 0 ? 10 : -10, 0]);
  const floatY = Math.sin((frame + delay * 3) / 22) * 7;

  return (
    <div
      style={{
        position: "absolute",
        left: `calc(50% + ${x}px)`,
        top: `calc(50% + ${y + floatY}px)`,
        transform: `translate(-50%, -50%) scale(${scale}) rotate(${rotation}deg)`,
        opacity,
        width: size,
        height: size * 0.7,
        borderRadius: 12,
        background: C.surface,
        border: `1.5px solid ${C.border}`,
        boxShadow: shadow(0.06),
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
        overflow: "hidden",
      }}
    >
      {children}
    </div>
  );
};

const ParticleBurst = ({ frame, startFrame }) => {
  const relFrame = Math.max(0, frame - startFrame);
  if (relFrame < 0 || relFrame > 60) return null;

  const particles = Array.from({ length: 24 }).map((_, i) => {
    const angle = (i / 24) * Math.PI * 2;
    const speed = 80 + (i % 4) * 35;
    const radius = relFrame * speed * 0.06;
    const x = Math.cos(angle) * radius;
    const y = Math.sin(angle) * radius;
    const size = interpolate(relFrame, [0, 50], [7, 2], { extrapolateRight: "clamp" });
    const opacity = interpolate(relFrame, [0, 15, 55], [0, 0.7, 0], { extrapolateRight: "clamp" });

    return (
      <div
        key={i}
        style={{
          position: "absolute",
          left: `calc(50% + ${x}px)`,
          top: `calc(50% + ${y}px)`,
          width: size,
          height: size,
          borderRadius: "50%",
          background: i % 3 === 0 ? C.primary : i % 3 === 1 ? C.primaryLight : C.primaryDark,
          opacity,
        }}
      />
    );
  });

  return <>{particles}</>;
};

const RadiatingRings = ({ frame, startFrame }) => {
  const relFrame = Math.max(0, frame - startFrame);
  return (
    <>
      {[0, 12, 24].map((delay, i) => {
        const ringFrame = Math.max(0, relFrame - delay);
        const ringRadius = ringFrame * 6;
        const ringOp = interpolate(ringFrame, [0, 8, 60], [0, 0.3, 0], { extrapolateRight: "clamp" });
        return (
          <div
            key={i}
            style={{
              position: "absolute",
              left: "50%",
              top: "50%",
              width: ringRadius * 2,
              height: ringRadius * 2,
              borderRadius: "50%",
              border: `2px solid ${C.primary}`,
              transform: "translate(-50%, -50%)",
              opacity: ringOp,
            }}
          />
        );
      })}
    </>
  );
};

export const OutroScene = () => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();

  const fragments = [
    { startX: -400, startY: -200, delay: 0, content: "🏺", label: "Katalog" },
    { startX: 350, startY: -180, delay: 6, content: "🛒", label: "Keranjang" },
    { startX: -350, startY: 150, delay: 12, content: "💳", label: "QRIS" },
    { startX: 400, startY: 180, delay: 18, content: "🔍", label: "QC" },
    { startX: -200, startY: -300, delay: 8, content: "📦", label: "Packing" },
    { startX: 200, startY: 300, delay: 14, content: "🏘️", label: "Multi-Lapak" },
    { startX: -450, startY: 0, delay: 4, content: "⚖️", label: "Escrow" },
    { startX: 450, startY: 0, delay: 10, content: "🚚", label: "Pengiriman" },
  ];

  // Logo reveal at frame 130 (slower)
  const logoFrame = Math.max(0, frame - 130);
  const logoScale = spring({ frame: logoFrame, fps, config: { damping: 12, stiffness: 60, mass: 1 } });
  const logoOpacity = interpolate(logoFrame, [0, 20], [0, 1], { extrapolateRight: "clamp" });

  // Tagline at frame 175
  const tagFrame = Math.max(0, frame - 175);
  const tagOpacity = interpolate(tagFrame, [0, 25], [0, 1], { extrapolateRight: "clamp" });
  const tagY = interpolate(tagFrame, [0, 25], [30, 0], { extrapolateRight: "clamp" });

  // Sub tagline at frame 210
  const subTagFrame = Math.max(0, frame - 210);
  const subTagOpacity = interpolate(subTagFrame, [0, 20], [0, 1], { extrapolateRight: "clamp" });

  // Website URL at frame 240
  const urlFrame = Math.max(0, frame - 240);
  const urlOpacity = interpolate(urlFrame, [0, 18], [0, 1], { extrapolateRight: "clamp" });

  const glowOpacity = interpolate(frame, [130, 160], [0, 0.15], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });

  // Loop fade at the end
  const loopFade = interpolate(frame, [270, 300], [1, 0], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });

  return (
    <AbsoluteFill style={{ backgroundColor: C.bg, fontFamily: FONT, overflow: "hidden", opacity: loopFade }}>
      <div
        style={{
          position: "absolute",
          left: "50%",
          top: "45%",
          width: 600,
          height: 600,
          borderRadius: "50%",
          background: `radial-gradient(circle, ${C.primary}30, transparent)`,
          transform: "translate(-50%, -50%)",
          opacity: glowOpacity,
          filter: "blur(40px)",
        }}
      />

      <RadiatingRings frame={frame} startFrame={135} />
      <ParticleBurst frame={frame} startFrame={135} />

      {fragments.map((frag, i) => (
        <UIFragment key={i} startX={frag.startX} startY={frag.startY} delay={frag.delay} frame={frame} fps={fps} size={100}>
          <div style={{ textAlign: "center" }}>
            <div style={{ fontSize: 28 }}>{frag.content}</div>
            <div style={{ fontSize: 10, fontWeight: 600, color: C.textSec, fontFamily: FONT, marginTop: 2 }}>{frag.label}</div>
          </div>
        </UIFragment>
      ))}

      {/* Logo */}
      <div
        style={{
          position: "absolute",
          left: "50%",
          top: "38%",
          transform: `translate(-50%, -50%) scale(${interpolate(logoScale, [0, 1], [0.2, 1])})`,
          opacity: logoOpacity,
          display: "flex",
          flexDirection: "column",
          alignItems: "center",
          gap: 20,
        }}
      >
        <div
          style={{
            width: 140,
            height: 140,
            borderRadius: 32,
            overflow: "hidden",
            border: `4px solid ${C.border}`,
            boxShadow: shadowLg(0.2),
          }}
        >
          <Img src={staticFile("logo-mark.jpeg")} style={{ width: "100%", height: "100%", objectFit: "cover" }} />
        </div>
        <h1 style={{ fontSize: 72, fontWeight: 800, color: C.text, margin: 0, letterSpacing: -2 }}>
          Kriya<span style={{ color: C.primary }}>Desa</span>
        </h1>
      </div>

      {/* Tagline */}
      <div
        style={{
          position: "absolute",
          left: "50%",
          top: "62%",
          transform: `translate(-50%, 0) translateY(${tagY}px)`,
          opacity: tagOpacity,
          textAlign: "center",
          width: "80%",
        }}
      >
        <p style={{ fontSize: 32, fontWeight: 700, color: C.text, margin: 0, lineHeight: 1.4 }}>
          Gerabah Asli Sanggar Desa,
          <br />
          <span style={{ color: C.primary }}>Aman Sampai Tujuan</span>
        </p>
      </div>

      {/* Sub tagline */}
      <div style={{ position: "absolute", left: "50%", top: "76%", transform: "translate(-50%, 0)", opacity: subTagOpacity, textAlign: "center" }}>
        <p style={{ fontSize: 20, fontWeight: 500, color: C.textSec, margin: 0, letterSpacing: 2 }}>
          1 BUMDes — Banyak Lapak — Khusus Gerabah
        </p>
      </div>

      {/* URL */}
      <div style={{ position: "absolute", left: "50%", bottom: 60, transform: "translate(-50%, 0)", opacity: urlOpacity }}>
        <div style={{ padding: "10px 32px", borderRadius: 50, background: `${C.primary}10`, border: `1.5px solid ${C.primary}30` }}>
          <span style={{ fontSize: 18, fontWeight: 700, color: C.primary, letterSpacing: 2 }}>kriyadesa.id</span>
        </div>
      </div>

      <div style={{ position: "absolute", top: 0, left: 0, width: "100%", height: 5, background: `linear-gradient(90deg, transparent, ${C.primary}, transparent)`, opacity: 0.6 }} />
      <div style={{ position: "absolute", bottom: 0, left: 0, width: "100%", height: 5, background: `linear-gradient(90deg, transparent, ${C.primary}, transparent)`, opacity: 0.6 }} />
    </AbsoluteFill>
  );
};
