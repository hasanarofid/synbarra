let context;

export async function unlockSound() {
  context ??= new AudioContext();
  if (context.state !== 'running') await context.resume();
}

export function playSound() {
  if (context?.state !== 'running') return false;
  const tone = context.createOscillator();
  const volume = context.createGain();
  const start = context.currentTime;
  tone.frequency.value = 784;
  volume.gain.setValueAtTime(0, start);
  volume.gain.linearRampToValueAtTime(0.12, start + 0.01);
  volume.gain.exponentialRampToValueAtTime(0.001, start + 0.28);
  tone.connect(volume).connect(context.destination);
  tone.start(start);
  tone.stop(start + 0.3);
  return true;
}

export function soundReady() {
  return context?.state === 'running';
}