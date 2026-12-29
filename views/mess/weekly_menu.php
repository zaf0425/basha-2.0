<?php require __DIR__ . '/../templates/header.php'; ?>

<?php
$tagBadgeStyles = [
    'Veg'              => 'background:#dcfce7; color:#166534; border:1px solid #86efac;',
    'Non-Veg'          => 'background:#fee2e2; color:#991b1b; border:1px solid #fca5a5;',
    'Nut/Seed Allergy' => 'background:#fef3c7; color:#92400e; border:1px solid #fcd34d;',
    'Lactose'          => 'background:#e0f2fe; color:#075985; border:1px solid #7dd3fc;',
    'Gluten'           => 'background:#f3e8ff; color:#6b21a8; border:1px solid #d8b4fe;',
    'High-Protein'     => 'background:#ccfbf1; color:#115e59; border:1px solid #5eead4;',
];
$availableTags = array_keys($tagBadgeStyles);
?>

<div class="container" style="max-width: 1320px; margin: 24px auto; padding: 0 16px;">
    <!-- Top Header Bento Card -->
    <div style="background:#fff; border-radius:18px; padding:24px; box-shadow:0 4px 16px rgba(0,0,0,0.06); margin-bottom:20px; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:16px;">
        <div>
            <h2 style="margin:0 0 6px 0; font-size:1.5rem; color:#0f172a;">
                <i class="fa-solid fa-utensils" style="color:#0284c7;"></i> Weekly Mess Menu & Nutrition
            </h2>
            <p style="margin:0; color:#64748b; font-size:0.92rem;">
                Rotation Cycle <strong>Week <?= (int)$weekNumber ?></strong> &bull;
                <?= $canEdit ? '<span style="color:#0f766e;font-weight:700;">Kitchen Staff Edit Mode</span>' : '<span>Student View-Only Schedule</span>' ?>
            </p>
        </div>

        <!-- Week Selector & Kitchen Shuffle Action -->
        <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
            <?php for ($w = 1; $w <= 4; $w++): ?>
                <a href="index.php?action=weekly_menu&week=<?= $w ?>"
                   style="padding:8px 14px; border-radius:10px; text-decoration:none; font-weight:600; font-size:0.88rem;
                          <?= $w === (int)$weekNumber ? 'background:#0284c7; color:#fff;' : 'background:#f1f5f9; color:#334155;' ?>">
                    Week <?= $w ?>
                </a>
            <?php endfor; ?>

            <?php if ($canEdit): ?>
                <form method="POST" action="index.php?action=shuffle_menu" style="margin:0;" onsubmit="return confirm('Shuffle all meals across days for Week <?= (int)$weekNumber ?>?');">
                    <input type="hidden" name="week_number" value="<?= (int)$weekNumber ?>">
                    <button type="submit" style="background:#f59e0b; color:#fff; border:none; padding:9px 16px; border-radius:10px; font-weight:700; cursor:pointer;">
                        <i class="fa-solid fa-shuffle"></i> Shuffle Week <?= (int)$weekNumber ?>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Allergy & Dietary Filter Pills (For Students & Staff) -->
    <div style="background:#fff; border-radius:16px; padding:16px 24px; box-shadow:0 2px 10px rgba(0,0,0,0.04); margin-bottom:20px; display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
        <span style="font-weight:700; font-size:0.88rem; color:#475569;">Filter by Dietary / Allergy Label:</span>
        <button type="button" onclick="filterMenuTag('ALL')" style="padding:6px 14px; border-radius:999px; border:1px solid #0f172a; background:#0f172a; color:#fff; font-size:0.8rem; font-weight:600; cursor:pointer;">
            Show All
        </button>
        <?php foreach ($availableTags as $tag): ?>
            <button type="button" onclick="filterMenuTag('<?= htmlspecialchars($tag) ?>')"
                    style="padding:6px 14px; border-radius:999px; font-size:0.8rem; font-weight:600; cursor:pointer; <?= $tagBadgeStyles[$tag] ?>">
                <?= htmlspecialchars($tag) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- Kitchen Staff Only: Add / Edit Dish Bento Form -->
    <?php if ($canEdit): ?>
    <div id="menuEditorCard" style="background:#ffffff; border:2px solid #bae6fd; border-radius:18px; padding:22px; margin-bottom:24px; box-shadow:0 4px 14px rgba(2,132,199,0.08);">
        <h3 id="editorTitle" style="margin:0 0 14px 0; font-size:1.1rem; color:#0369a1;">
            Add Food Item to Week <?= (int)$weekNumber ?>
        </h3>
        <form method="POST" action="index.php?action=save_menu_item" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap:12px; align-items:end;">
            <input type="hidden" name="week_number" value="<?= (int)$weekNumber ?>">
            <input type="hidden" name="menu_item_id" id="edit_menu_item_id" value="">

            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px; color:#334155;">Day</label>
                <select name="day_of_week" id="edit_day" required style="width:100%; padding:9px; border-radius:8px; border:1px solid #cbd5e1;">
                    <?php foreach ($days as $d): ?>
                        <option value="<?= $d ?>"><?= $d ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px; color:#334155;">Meal Slot</label>
                <select name="meal_type" id="edit_meal" required style="width:100%; padding:9px; border-radius:8px; border:1px solid #cbd5e1;">
                    <?php foreach ($meals as $m): ?>
                        <option value="<?= $m ?>"><?= $m ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="grid-column: span 2;">
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px; color:#334155;">Food Item Name</label>
                <input type="text" name="food_name" id="edit_food_name" placeholder="e.g., Chicken Biryani & Borhani" required style="width:100%; padding:9px; border-radius:8px; border:1px solid #cbd5e1;">
            </div>

            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px; color:#334155;">Calories (kcal)</label>
                <input type="number" name="calories" id="edit_calories" min="0" value="450" style="width:100%; padding:9px; border-radius:8px; border:1px solid #cbd5e1;">
            </div>

            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px; color:#334155;">Protein (g)</label>
                <input type="number" step="0.1" name="protein_g" id="edit_protein" min="0" value="15.0" style="width:100%; padding:9px; border-radius:8px; border:1px solid #cbd5e1;">
            </div>

            <div style="grid-column: 1 / -1;">
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:6px; color:#334155;">Dietary & Allergy Labels (Select Multiple)</label>
                <div style="display:flex; flex-wrap:wrap; gap:10px;">
                    <?php foreach ($availableTags as $tag): ?>
                        <label style="display:flex; align-items:center; gap:6px; font-size:0.85rem; background:#f8fafc; padding:6px 12px; border-radius:8px; border:1px solid #cbd5e1; cursor:pointer;">
                            <input type="checkbox" name="tags[]" value="<?= htmlspecialchars($tag) ?>" class="edit_tag_checkbox">
                            <?= htmlspecialchars($tag) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div style="grid-column: 1 / -1; display:flex; gap:10px;">
                <button type="submit" style="background:#0284c7; color:#fff; border:none; padding:10px 22px; border-radius:10px; font-weight:700; cursor:pointer;">
                    Save Dish
                </button>
                <button type="button" onclick="resetMenuEditor()" style="background:#e2e8f0; color:#334155; border:none; padding:10px 16px; border-radius:10px; font-weight:600; cursor:pointer;">
                    Clear Form
                </button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- 7-Day Bento Grid Schedule -->
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap:18px;">
        <?php foreach ($days as $day): ?>
            <div style="background:#fff; border-radius:18px; padding:20px; box-shadow:0 4px 14px rgba(0,0,0,0.05); border:1px solid #f1f5f9;">
                <h3 style="margin:0 0 14px 0; padding-bottom:10px; border-bottom:2px solid #f1f5f9; font-size:1.15rem; color:#0f172a;">
                    <?= $day ?>
                </h3>

                <?php foreach ($meals as $meal): ?>
                    <div style="margin-bottom:14px;">
                        <div style="font-size:0.78rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; color:#0284c7; margin-bottom:6px;">
                            <?= $meal ?>
                        </div>

                        <?php if (empty($menuGrid[$day][$meal])): ?>
                            <div style="font-size:0.84rem; color:#94a3b8; font-style:italic; padding:4px 0;">No items scheduled</div>
                        <?php else: ?>
                            <?php foreach ($menuGrid[$day][$meal] as $item): ?>
                                <?php $itemTags = array_filter(array_map('trim', explode(',', $item['tags']))); ?>
                                <div class="menu-dish-card" data-tags="<?= htmlspecialchars($item['tags']) ?>"
                                     style="background:#f8fafc; border-radius:12px; padding:11px 13px; margin-bottom:8px; border:1px solid #e2e8f0;">
                                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                                        <strong style="font-size:0.93rem; color:#1e293b;"><?= htmlspecialchars($item['food_name']) ?></strong>
                                        <span style="font-size:0.76rem; color:#475569; white-space:nowrap; font-weight:600;">
                                            <?= (int)$item['calories'] ?> kcal &bull; <?= number_format((float)$item['protein_g'], 1) ?>g P
                                        </span>
                                    </div>

                                    <!-- Multi-Label Nutrition & Allergy Badges -->
                                    <?php if (!empty($itemTags)): ?>
                                        <div style="display:flex; flex-wrap:wrap; gap:5px; margin-top:7px;">
                                            <?php foreach ($itemTags as $t): ?>
                                                <?php $style = $tagBadgeStyles[$t] ?? 'background:#e2e8f0; color:#334155;'; ?>
                                                <span style="font-size:0.72rem; font-weight:600; padding:2px 8px; border-radius:999px; <?= $style ?>">
                                                    <?= htmlspecialchars($t) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Kitchen Staff Edit / Delete Controls -->
                                    <?php if ($canEdit): ?>
                                        <div style="display:flex; gap:8px; margin-top:8px; padding-top:6px; border-top:1px dashed #cbd5e1;">
                                            <button type="button"
                                                    onclick='populateMenuEditor(<?= json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                                    style="font-size:0.75rem; background:#e0f2fe; color:#0369a1; border:none; padding:4px 10px; border-radius:6px; cursor:pointer; font-weight:600;">
                                                Edit
                                            </button>
                                            <form method="POST" action="index.php?action=delete_menu_item" style="margin:0;" onsubmit="return confirm('Remove this dish?');">
                                                <input type="hidden" name="menu_item_id" value="<?= (int)$item['menu_item_id'] ?>">
                                                <input type="hidden" name="week_number" value="<?= (int)$weekNumber ?>">
                                                <button type="submit" style="font-size:0.75rem; background:#fee2e2; color:#b91c1c; border:none; padding:4px 10px; border-radius:6px; cursor:pointer; font-weight:600;">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
function filterMenuTag(tag) {
    document.querySelectorAll('.menu-dish-card').forEach(card => {
        if (tag === 'ALL') {
            card.style.display = 'block';
            return;
        }
        const tags = (card.getAttribute('data-tags') || '').split(',').map(t => t.trim());
        card.style.display = tags.includes(tag) ? 'block' : 'none';
    });
}

function populateMenuEditor(item) {
    document.getElementById('editorTitle').innerText = 'Edit Dish #' + item.menu_item_id;
    document.getElementById('edit_menu_item_id').value = item.menu_item_id;
    document.getElementById('edit_day').value = item.day_of_week;
    document.getElementById('edit_meal').value = item.meal_type;
    document.getElementById('edit_food_name').value = item.food_name;
    document.getElementById('edit_calories').value = item.calories;
    document.getElementById('edit_protein').value = item.protein_g;

    const selectedTags = (item.tags || '').split(',').map(t => t.trim());
    document.querySelectorAll('.edit_tag_checkbox').forEach(cb => {
        cb.checked = selectedTags.includes(cb.value);
    });
    document.getElementById('menuEditorCard').scrollIntoView({ behavior: 'smooth' });
}

function resetMenuEditor() {
    document.getElementById('editorTitle').innerText = 'Add Food Item to Week <?= (int)$weekNumber ?>';
    document.getElementById('edit_menu_item_id').value = '';
    document.getElementById('edit_food_name').value = '';
    document.querySelectorAll('.edit_tag_checkbox').forEach(cb => cb.checked = false);
}
</script>

<?php require __DIR__ . '/../templates/footer.php'; ?>