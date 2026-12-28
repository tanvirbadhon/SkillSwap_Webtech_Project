<?php if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; } ?>
<main class="page">
    <section class="page-heading" aria-labelledby="browse-title">
        <h1 id="browse-title">Browse skills</h1>
        <p>Find a skill to learn or share your own.</p>
    </section>
    <form id="browseFilters" class="filters" role="search">
        <label class="search-field">
            Search skills
            <input type="search" name="search" placeholder="Skill, topic or teacher" autocomplete="off">
        </label>
        <label>Category
            <select name="category">
                <option value="">All categories</option>
                <?php foreach (SKILL_CATEGORIES as $category): ?>
                    <option><?= escape($category) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Level
            <select name="level">
                <option value="">All levels</option>
                <?php foreach (SKILL_LEVELS as $level): ?>
                    <option><?= escape($level) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Rating
            <select name="rating">
                <option value="0">Any rating</option>
                <option value="4.5">4.5 and up</option>
                <option value="4">4 and up</option>
                <option value="3">3 and up</option>
            </select>
        </label>
        <button type="reset" class="secondary">Clear</button>
    </form>
    <section id="results" aria-live="polite" aria-busy="true">
        <p class="empty-state">Loading skills…</p>
    </section>
</main>
