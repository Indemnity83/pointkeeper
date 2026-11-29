import { execFileSync } from 'node:child_process';
import { existsSync, readFileSync, rmSync } from 'node:fs';
import { resolve } from 'node:path';
import { describe, expect, it } from 'vitest';

// HACS installs a Dashboard repo by looking for `hacs.json`'s `filename` in the latest
// release's assets, so the build, hacs.json and the release workflow must agree on it.
const card = resolve(import.meta.dirname, '..');
const repo = resolve(card, '../..');
const hacs = JSON.parse(readFileSync(resolve(repo, 'hacs.json'), 'utf8')) as Record<string, unknown>;

describe('HACS release', () => {
  it('names the card the way the ticket and dashboards expect', () => {
    expect(hacs.filename).toBe('pointkeeper-card.js');
    expect(hacs.name).toBe('Pointkeeper Card');
  });

  it('builds the file hacs.json tells HACS to look for', () => {
    const built = resolve(card, 'dist', String(hacs.filename));
    rmSync(built, { force: true });
    execFileSync('npm', ['run', 'build', '--silent'], { cwd: card, stdio: 'pipe' });
    expect(existsSync(built)).toBe(true);
    expect(readFileSync(built, 'utf8')).toContain('pointkeeper-card');
  }, 30_000);

  it('attaches that built file to the release', () => {
    const workflow = readFileSync(resolve(repo, '.github/workflows/release-card.yml'), 'utf8');
    expect(workflow).toContain(`resources/ha/dist/${String(hacs.filename)}`);
  });
});
