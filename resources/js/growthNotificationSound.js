let context;
let sample;
let buffer;

export async function unlockSound() {
  context ??= new AudioContext();
  const resume = context.state !== 'running' ? context.resume() : Promise.resolve();
  sample ??= fetch('/sounds/happy_bells.wav').then(response => {
    if (!response.ok) throw new Error('Suara pengingat tidak tersedia.');
    return response.arrayBuffer();
  }).then(bytes => context.decodeAudioData(bytes)).catch(error => {
    sample = undefined;
    throw error;
  });
  const [, decoded] = await Promise.all([resume, sample]);
  buffer = decoded;
}

export function playSound() {
  if (!soundReady()) return false;
  const source = context.createBufferSource();
  source.buffer = buffer;
  source.connect(context.destination);
  source.start();
  return true;
}

export function soundReady() {
  return context?.state === 'running' && !!buffer;
}