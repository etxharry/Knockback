import './landing.css';

const CHECKS = [
  ['Your security certificate', 'Whether browsers trust it, and when it expires.'],
  ['Scripts on your home page', 'A new or changed script can be an update, or something that should not be there.'],
  ['Secure connections', 'Whether visitors are moved from http to https.'],
  ['Browser protections', 'Settings that limit framing, file guessing and which scripts can run.'],
];

const FAQ = [
  ['Will it make my website secure?', 'No. It spots certain problems and explains them. A clean result does not prove a site is safe.'],
  ['Do I need to be technical?', 'No. Each result says how serious it is and what to do, or to forward it to your developer.'],
  ['Does it check my checkout page?', 'Not yet. Today it checks your home page.'],
  ['Why verify my website?', 'Daily checks are only for owners. You add a short code to your domain or website to show it is yours.'],
];

export default function Landing({ onStart }) {
  return (
    <div className="landing">
      <nav>
        <strong>Security Audit</strong>
        <button className="link" onClick={onStart}>Log in</button>
      </nav>

      <section className="hero">
        <div>
          <h1>Know when something changes on your shop’s website</h1>
          <p>Plain-English security checks for small businesses. See what happened, how serious it is and what to do next.</p>
          <button onClick={onStart}>Check my website</button>
        </div>
        <figure>
          <div className="alert">
            <b>High</b>
            <h3>A new script appeared on your page.</h3>
            <p>Ask your developer whether they added it.</p>
          </div>
          <figcaption>Example alert</figcaption>
        </figure>
      </section>

      <section>
        <h2>What we check</h2>
        <dl>
          {CHECKS.map(([title, text]) => <div key={title}><dt>{title}</dt><dd>{text}</dd></div>)}
        </dl>
      </section>

      <section>
        <h2>How it works</h2>
        <ol>
          <li>Create an account and confirm your email.</li>
          <li>Enter your website address and scan it.</li>
          <li>Verify it is yours to have it checked daily, with email alerts for serious new problems.</li>
        </ol>
      </section>

      <section>
        <h2>Why we are building this</h2>
        <p>Many small businesses rely on their website but have no one watching it. Security reports are often written for specialists. We want ours to make sense to the owner.</p>
      </section>

      <section>
        <h2>Price</h2>
        <p>We are not charging yet. The planned price is about £10 a month.</p>
      </section>

      <section>
        <h2>Questions</h2>
        {FAQ.map(([q, a]) => <details key={q}><summary>{q}</summary><p>{a}</p></details>)}
      </section>

      <footer>
        <button onClick={onStart}>Check my website</button>
      </footer>
    </div>
  );
}
