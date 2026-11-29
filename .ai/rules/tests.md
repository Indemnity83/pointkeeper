---
paths:
  - 'tests/**'
---

# Tests

## Tests are Pest

Feature tests use `TestCase` through `tests/Pest.php`. Each test is an `it('…')` or `test('…')` whose name states the rule it proves, as a sentence ("it closes an open Task as Missed at Rollover"). Use `expect()` for values. HTTP and Livewire assertions stay chained on the response or the component (`->assertOk()`, `->assertHasErrors()`). Use a dataset when the same rule has several boundary cases.

## Tests prove behavior, not presentation

You must be able to change copy, color, order and layout without touching a test.

KEEP:
- that a page renders at all (`assertOk`);
- markup that makes behavior work: `wire:` attributes, form actions and routes, `data-test` hooks;
- values that come out of business logic: Points, balances, counts, dates;
- labels asserted through their source (`TaskStatus::Missed->label()`), never as a literal;
- validation by key and rule (`assertHasErrors(['points' => 'required'])`), and the message only when it carries computed data;
- contract output: the MQTT topics and payloads, which the card depends on;
- component flags only when they gate a behavior.

DROP: wording, ordering or position (`assertSeeInOrder` on display order), CSS classes and colors, layout structure, and UI-only flags (a modal is open, a tab is selected).

Find a control by `data-test`, then by its `wire:` or route attribute, never by its text or class. Add `data-test` hooks to views as needed.

Layers: the lowest layer that owns a rule (a domain class, a model, a support class) tests every case. Its caller keeps one happy-path wiring test and one failure wiring test. A modal opening, a `wire:model` round trip and a Flux control are Livewire tests; `assertDispatched('modal-show', …)` counts as wiring, not as a UI-only flag. Prove access at the middleware or route, not by checking that a link is absent.

Pruning: trim a mixed test, don't delete it. A test is redundant only when another test fails for every defect it would catch, boundary cases included, and it states no rule in its name that no other test states. Line coverage can't tell a boundary case from the happy path.

## Tests send nothing over the network

An unfaked call must throw rather than leave the test: call `Http::preventStrayRequests()` in setup. MQTT goes through the recording gateway (`app/Mqtt`), not a broker. Give a round-trip test that does start a test broker a timeout, so a hung client can't stall the suite (spec, lessons from the spikes).

## Don't assert what seeders produce

A seeder's contents change with every app change. Test that a seeder runs, and nothing more.

## Console prompts in a production-env test

Laravel routes Prompts (`confirm()`, `ConfirmableTrait::confirmToProceed()`) through the console's own questions only while `runningUnitTests()`. A test that sets `$this->app['env']` to production or staging loses that. The prompt then sees no TTY and silently returns its default, so `expectsConfirmation()` fails with "was not asked", depending on test order (`Prompt::fallbackWhen()` is sticky per process). Call `Prompt::fallbackWhen(true)` in the `beforeEach()` of such a test. `PendingCommand` ignores `--no-interaction`; to prove a non-interactive run, use `withoutMockingConsoleOutput()` and assert the exit code.

## Blade::render with a Flux input or textarea shares an empty $errors first

Blaze folds a `flux:input` or `flux:textarea` with static attributes into the calling template. The `@unblaze` part it inlines reads `$errors`, which only a web request shares (`ShareErrorsFromSession`). A component test that renders one through `Blade::render` has no request, so it fails with "Undefined variable $errors", but only when the view compiles cold. A recompile can fall back to the unfolded component, which reads its own bag. In a parallel run each worker compiles into its own `storage/framework/views/test_N`, so the failure comes and goes with which worker gets the test. Call `$this->withViewErrors([])` before such a render. To reproduce, run `php artisan view:clear` before the run.
