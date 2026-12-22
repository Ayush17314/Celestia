<dialog id="registration" class="registration" aria-labelledby="registration-title">
    <div class="dialog-shell">
        <header class="dialog-header">
            <p class="kicker"><?= icon('plane-takeoff') ?> Careers at Celestia</p>
            <h2 id="registration-title" tabindex="-1">Begin Your Career Journey with Celestia</h2>
            <button class="dialog-close" type="button" data-close aria-label="Close registration"><?= icon('x') ?></button>
        </header>
        <form id="application-form" action="api/register.php" method="post" novalidate>
            <input type="hidden" name="csrf" value="<?= e($token) ?>">
            <div class="honeypot" aria-hidden="true"><label for="website">Leave this field empty</label><input type="text" id="website" name="website" tabindex="-1" autocomplete="off"></div>
            <p class="form-note">Fields marked * are required.</p>
            <div class="field-grid">
                <?php foreach (APPLICATION_FIELDS as $field => [$label, $length, $required]): ?>
                <div class="field<?= $field === 'information' ? ' field-wide' : '' ?>">
                    <label for="<?= e($field) ?>"><?= e($label) ?><?= $required ? ' <span aria-hidden="true">*</span>' : ' <small>(optional)</small>' ?></label>
                    <?php if ($field === 'position' || $field === 'experience'): ?>
                    <select name="<?= e($field) ?>" id="<?= e($field) ?>" required aria-describedby="<?= e($field) ?>-error">
                        <option value="">Select <?= $field === 'position' ? 'a position' : 'experience' ?></option>
                        <?php foreach ($field === 'position' ? array_keys(JOBS) : EXPERIENCES as $option): ?>
                        <option value="<?= e($option) ?>"><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php elseif ($field === 'information'): ?>
                    <textarea name="<?= e($field) ?>" id="<?= e($field) ?>" maxlength="<?= $length ?>" rows="3" aria-describedby="<?= e($field) ?>-error"></textarea>
                    <?php else: ?>
                    <?php
                    $type = ['email' => 'email', 'mobile' => 'tel'][$field] ?? 'text';
                    $autocomplete = ['name' => 'name', 'mobile' => 'tel', 'email' => 'email', 'city' => 'address-level2', 'state' => 'address-level1'][$field] ?? '';
                    ?>
                    <input type="<?= e($type) ?>" name="<?= e($field) ?>" id="<?= e($field) ?>" maxlength="<?= $length ?>"
                        <?= $autocomplete !== '' ? 'autocomplete="' . e($autocomplete) . '"' : '' ?> <?= $required ? 'required' : '' ?>
                        aria-describedby="<?= e($field) ?>-error">
                    <?php endif; ?>
                    <span class="field-error" id="<?= e($field) ?>-error"></span>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="consent field">
                <div class="consent-line">
                    <input type="checkbox" name="consent" value="yes" id="consent" required aria-describedby="consent-error">
                    <label for="consent">I consent to Celestia using my information for recruitment purposes. *</label>
                </div>
                <a href="privacy-policy.php" target="_blank" rel="noopener">Read the Privacy Policy (opens in a new tab)</a>
                <span class="field-error" id="consent-error"></span>
            </div>
            <div class="form-error" id="application-error" role="alert" hidden></div>
            <button class="button button-gold submit-button" type="submit"><span>Submit Application</span><?= icon('arrow-up-right') ?><i class="spinner" aria-hidden="true"></i></button>
            <span class="sr-only" id="submission-status" role="status"></span>
        </form>
        <section class="application-success" id="application-success" hidden>
            <span class="icon-tile"><?= icon('circle-check') ?></span>
            <h3 tabindex="-1">Application received</h3>
            <p id="application-message"></p>
            <p class="reference"><span>Application reference</span><strong id="application-id"></strong></p>
            <button class="button button-dark" type="button" data-close>Done</button>
        </section>
    </div>
</dialog>

