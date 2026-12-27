import { useState } from 'react';
import { api } from './api';

const ORDER = ['critical', 'high', 'medium', 'low'];
const passed = (f) => f.what_to_do === 'Nothing to do now.';
const forDeveloper = (f) => f.what_to_do.startsWith('Ask your developer to ');

function verdict(problems) {
  const urgent = problems.filter((f) => ['critical', 'high'].includes(f.severity)).length;
  const soon = problems.filter((f) => f.severity === 'medium').length;
  const minor = problems.length - urgent - soon;
  const head = urgent ? `${urgent} urgent problem(s). Act today.` : 'No urgent problems found.';
  return `${head} ${soon} to improve soon, ${minor} minor.`;
}

function readable(evidence) {
  if (!evidence.endsWith(' GMT')) return evidence;
  const date = new Date(evidence);
  return Number.isNaN(date.getTime()) ? evidence
    : `Expires ${date.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' })}`;
}

function Finding({ f, domain }) {
  const technical = forDeveloper(f);
  const evidence = f.evidence === `https://${domain}/` ? '' : readable(f.evidence);
  return (
    <article className={`card ${f.severity}`}>
      <span className="badge">{f.severity.toUpperCase()}</span>
      <h3>{f.what_happened}</h3>
      <p>{technical ? 'Forward this to your developer.' : f.what_to_do}</p>
      {(technical || evidence) && (
        <details>
          <summary>Details</summary>
          {technical && <p>{f.what_to_do}</p>}
          {evidence && <small>{evidence}</small>}
        </details>
      )}
    </article>
  );
}

function Approve({ token, siteId }) {
  const [message, setMessage] = useState('');
  const approve = () => api(`/sites/${siteId}/approve-scripts`, { token, method: 'POST' })
    .then(() => setMessage('Saved. These scripts will not be reported again unless they change.'))
    .catch((e) => setMessage(e.message));

  return (
    <div className="card">
      <p>Did you or your developer make these script changes? Only approve them if you are sure.</p>
      {message ? <p>{message}</p> : <button onClick={approve}>Yes, these changes are ours</button>}
    </div>
  );
}

export default function Report({ result, domain, token }) {
  const findings = [...result.findings].sort((a, b) => ORDER.indexOf(a.severity) - ORDER.indexOf(b.severity));
  const problems = findings ? findings.filter((f) => !passed(f)) : [];
  const checksPassed = findings ? findings.filter(passed) : [];

  return (
        <section>
          <h2>{domain}</h2>
          <p className={`card verdict ${result.scan.status !== 'done' || problems.some((f) => ['high', 'critical'].includes(f.severity)) ? 'urgent' : ''}`}>
            <strong>{result.scan.status === 'done' ? verdict(problems) : 'We could not finish this scan.'}</strong>
          </p>
          {problems.map((f) => <Finding key={f.id} f={f} domain={domain} />)}
          {problems.some((f) => /script (appeared|on your .*page has changed)/.test(f.what_happened)) && (
            <Approve key={result.scan.id} token={token} siteId={result.scan.site_id} />
          )}
          {checksPassed.length > 0 && (
            <>
              <h3>Checks that passed</h3>
              <ul>
                {checksPassed.map((f) => <li key={f.id}>{f.what_happened} {readable(f.evidence)}.</li>)}
              </ul>
            </>
          )}
          <p>A scan cannot prove that a website is secure.</p>
        </section>
  );
}
