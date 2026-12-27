const RESULTS = [
  ['ok', 'Certificate', 'Trusted by browsers'],
  ['warn', 'Scripts', 'A new script appeared'],
  ['ok', 'Secure connection', 'Visitors moved to https'],
];

export default function ShieldScan() {
  return (
    <figure className="scan">
      <svg viewBox="0 0 200 220" aria-hidden="true">
        <defs>
          <clipPath id="shield"><path d="M100 10 180 40v60c0 55-35 92-80 110C55 192 20 155 20 100V40Z" /></clipPath>
          <linearGradient id="beam" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stopColor="#a78bfa" stopOpacity="0" />
            <stop offset="1" stopColor="#c4b5fd" stopOpacity=".85" />
          </linearGradient>
        </defs>
        <path className="shape" d="M100 10 180 40v60c0 55-35 92-80 110C55 192 20 155 20 100V40Z" />
        <g clipPath="url(#shield)"><rect className="beam" x="0" y="-60" width="200" height="60" fill="url(#beam)" /></g>
        <path className="tick" d="m66 108 24 24 46-50" />
      </svg>
      <ul>
        {RESULTS.map(([kind, name, text], i) => (
          <li key={name} className={kind} style={{ animationDelay: `${0.6 + i * 0.7}s` }}>
            <b>{name}</b><span>{text}</span>
          </li>
        ))}
      </ul>
      <figcaption>Example scan</figcaption>
    </figure>
  );
}
