/*
 * KriyaDesa Bumper — Shared Design Tokens & Helpers
 * Palette: Terakota & Kriya Desa
 */

export const C = {
  primary: "#B85032",
  primaryDark: "#963D24",
  primaryLight: "#D4826A",
  bg: "#FAF7F2",
  surface: "#FFFFFF",
  border: "#E8DFD5",
  borderLight: "#F0EBE4",
  text: "#26211D",
  textSec: "#6E655F",
  textLight: "#9B9188",
  green: "#2E6F40",
  greenBg: "#EBF5EE",
  amber: "#B45309",
  amberBg: "#FEF3C7",
  red: "#B91C1C",
  redBg: "#FEE2E2",
};

export const FONT = "Figtree, 'Segoe UI', system-ui, sans-serif";

export const shadow = (opacity = 0.08) =>
  `0 8px 32px rgba(38,33,29,${opacity})`;

export const shadowLg = (opacity = 0.12) =>
  `0 16px 48px rgba(38,33,29,${opacity})`;
