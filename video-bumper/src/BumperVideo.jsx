import {
  AbsoluteFill,
  Sequence,
  useCurrentFrame,
  interpolate,
} from "remotion";
import { C, FONT } from "./theme";
import { IntroScene } from "./scenes/Intro";
import { Scene1Catalog } from "./scenes/Scene1Catalog";
import { Scene2Cart } from "./scenes/Scene2Cart";
import { Scene3QRIS } from "./scenes/Scene3QRIS";
import { Scene4QC } from "./scenes/Scene4QC";
import { OutroScene } from "./scenes/Outro";

/*
 * KriyaDesa Bumper — 60s Promo Video (1800 frames @ 30fps)
 *
 * Timeline:
 *   Intro:        0–300    (0s–10s)   Potter hands → Homepage
 *   Scene 1:    300–600   (10s–20s)   Katalog Multi-Lapak
 *   Scene 2:    600–900   (20s–30s)   Keranjang & Packing
 *   Scene 3:   900–1200   (30s–40s)   QRIS & Split-Order
 *   Scene 4:  1200–1500   (40s–50s)   Gudang QC & Escrow
 *   Outro:    1500–1800   (50s–60s)   Logo Reveal + Tagline
 */

const SceneTransition = ({ frame, startFrame, duration = 20 }) => {
  const progress = interpolate(frame, [startFrame, startFrame + duration], [0, 1], {
    extrapolateLeft: "clamp",
    extrapolateRight: "clamp",
  });

  if (progress <= 0 || progress >= 1) return null;

  return (
    <AbsoluteFill style={{ zIndex: 100 }}>
      <div
        style={{
          position: "absolute",
          top: 0,
          left: 0,
          width: `${progress * 120}%`,
          height: "100%",
          background: `linear-gradient(90deg, ${C.primary}, ${C.primaryDark})`,
          transform: `translateX(${progress > 0.5 ? (progress - 0.5) * 200 : 0}%)`,
          opacity: interpolate(progress, [0, 0.3, 0.7, 1], [0, 1, 1, 0]),
        }}
      />
    </AbsoluteFill>
  );
};

export const BumperVideo = () => {
  const frame = useCurrentFrame();

  return (
    <AbsoluteFill style={{ backgroundColor: C.bg, fontFamily: FONT }}>
      {/* INTRO: 0–300 */}
      <Sequence from={0} durationInFrames={310}>
        <IntroScene />
      </Sequence>

      {/* SCENE 1: Katalog Multi-Lapak 300–600 */}
      <Sequence from={300} durationInFrames={310}>
        <Scene1Catalog />
      </Sequence>

      {/* SCENE 2: Keranjang & Packing 600–900 */}
      <Sequence from={600} durationInFrames={310}>
        <Scene2Cart />
      </Sequence>

      {/* SCENE 3: QRIS & Split-Order 900–1200 */}
      <Sequence from={900} durationInFrames={310}>
        <Scene3QRIS />
      </Sequence>

      {/* SCENE 4: Gudang QC & Escrow 1200–1500 */}
      <Sequence from={1200} durationInFrames={310}>
        <Scene4QC />
      </Sequence>

      {/* OUTRO: Logo Reveal 1500–1800 */}
      <Sequence from={1500} durationInFrames={300}>
        <OutroScene />
      </Sequence>

      {/* Scene transitions */}
      <SceneTransition frame={frame} startFrame={290} duration={22} />
      <SceneTransition frame={frame} startFrame={590} duration={22} />
      <SceneTransition frame={frame} startFrame={890} duration={22} />
      <SceneTransition frame={frame} startFrame={1190} duration={22} />
      <SceneTransition frame={frame} startFrame={1490} duration={22} />
    </AbsoluteFill>
  );
};
