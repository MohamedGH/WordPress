const { test, expect } = require('@playwright/test');
const fs = require('node:fs/promises');

const PRODUCT_TITLE = 'Produit E2E LocalCommerce';
const CONTACT_PAGE_ID = process.env.LC_E2E_CONTACT_PAGE_ID;

async function signInAsAdmin(page) {
  await page.goto('/wp-login.php');
  const username = page.getByLabel('Username or Email Address');
  const password = page.getByLabel('Password', { exact: true });
  await username.fill('admin');
  await password.fill('password');
  await expect(username).toHaveValue('admin');
  await expect(password).toHaveValue('password');
  await page.getByRole('button', { name: 'Log In' }).click();
  await expect(page).toHaveURL(/\/wp-admin\//, { timeout: 20000 });
}

async function assertLocalCommerceFitsViewport(page) {
  const pageMetrics = await page.evaluate(() => {
    const viewportWidth = document.documentElement.clientWidth || window.innerWidth;
    const documentWidth = Math.max(
      document.documentElement.scrollWidth,
      document.body ? document.body.scrollWidth : 0
    );

    return { viewportWidth, documentWidth };
  });

  expect(
    pageMetrics.documentWidth,
    'La page génère un débordement horizontal et une barre de défilement latérale.'
  ).toBeLessThanOrEqual(pageMetrics.viewportWidth + 2);

  const root = page.locator('.lc-admin').first();
  if (!(await root.count())) return;

  const metrics = await root.evaluate((element) => {
    const rect = element.getBoundingClientRect();
    return {
      viewportWidth: document.documentElement.clientWidth || window.innerWidth,
      rightEdge: rect.right,
      horizontalOverflow: element.scrollWidth - element.clientWidth
    };
  });

  expect(metrics.rightEdge, 'Le conteneur LocalCommerce dépasse du viewport.').toBeLessThanOrEqual(metrics.viewportWidth + 2);
  expect(metrics.horizontalOverflow, 'Le conteneur LocalCommerce déborde horizontalement.').toBeLessThanOrEqual(2);
}

async function captureScreen(page, testInfo, filename) {
  await assertLocalCommerceFitsViewport(page);
  await page.screenshot({
    path: testInfo.outputPath(filename),
    fullPage: true,
    animations: 'disabled'
  });
}

async function expectMinimumTouchHeight(locator, minimum = 44) {
  const box = await locator.boundingBox();
  expect(box, 'La cible tactile doit être visible.').not.toBeNull();
  expect(
    box.height,
    'La cible tactile est trop petite pour une utilisation au doigt.'
  ).toBeGreaterThanOrEqual(minimum);
}

test.beforeEach(async ({ page }) => {
  await signInAsAdmin(page);
});

test('tableau de bord commerçant et accès rapides', async ({ page }, testInfo) => {
  await page.goto('/wp-admin/admin.php?page=localcommerce-manager');

  await expect(page.getByRole('heading', { name: 'Bienvenue chez LocalCommerce QA' })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Vue d’ensemble' })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Gérer mon activité' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Gérer le catalogue' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Gérer le stock' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Gérer les commandes' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Réaliser un inventaire' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Suivre les ventes' })).toBeVisible();

  if (testInfo.project.name.startsWith('mobile-')) {
    const actionHeights = await page.locator('.lc-dashboard-header__actions .button').evaluateAll((buttons) =>
      buttons.map((button) => button.getBoundingClientRect().height)
    );
    expect(actionHeights).toHaveLength(2);
    for (const height of actionHeights) {
      expect(height, 'Un raccourci du tableau de bord est anormalement haut sur mobile.').toBeLessThanOrEqual(60);
      expect(height, 'Un raccourci du tableau de bord est trop petit pour le tactile.').toBeGreaterThanOrEqual(40);
    }
    const cardLinks = page.locator('.lc-dashboard .lc-action-card__link');
    await expect(cardLinks).not.toHaveCount(0);
    for (const link of await cardLinks.all()) {
      await expectMinimumTouchHeight(link);
    }
  }

  await captureScreen(page, testInfo, 'dashboard.png');
});

test('catalogue produits : ouvrir la liste puis une fiche', async ({ page }, testInfo) => {
  await page.goto('/wp-admin/admin.php?page=localcommerce-manager');
  await page.getByRole('link', { name: 'Gérer le catalogue' }).click();
  await expect(page).toHaveURL(/page=localcommerce-products/);

  await page.getByRole('link', { name: 'Ouvrir le catalogue' }).click();
  await expect(page).toHaveURL(/edit\.php\?post_type=lc_product/);

  const productRow = page.locator('#the-list tr').filter({ hasText: PRODUCT_TITLE }).first();
  await expect(productRow).toBeVisible();
  await productRow.locator('a.row-title').click();

  const welcomeDialog = page.getByRole('dialog', { name: 'Welcome to the editor' });
  await welcomeDialog.waitFor({ state: 'visible', timeout: 4000 }).catch(() => {});
  if (await welcomeDialog.isVisible().catch(() => false)) {
    await welcomeDialog.getByRole('button', { name: 'Close', exact: true }).click();
    await expect(welcomeDialog).toBeHidden();
  }

  const titleInput = page.frameLocator('iframe').getByRole('textbox', { name: 'Add title' });
  await expect(titleInput).toBeVisible({ timeout: 20000 });
  await expect(titleInput).toHaveText(PRODUCT_TITLE);
  await assertLocalCommerceFitsViewport(page);

  await page.screenshot({
    path: testInfo.outputPath('product-editor.png'),
    fullPage: true,
    animations: 'disabled'
  });
});

test('formulaire public puis traitement d’une demande client', async ({ page }, testInfo) => {
  expect(CONTACT_PAGE_ID, 'La page de contact E2E doit être créée avant Playwright.').toBeTruthy();

  await page.goto('/?page_id=' + CONTACT_PAGE_ID);
  const contactForm = page.locator('.localcommerce-contact-form__form');
  await expect(contactForm).toBeVisible();
  await expect(contactForm).toHaveCSS('display', 'grid');

  const firstContactField = page.locator('.localcommerce-contact-form__field').first();
  const firstContactControl = firstContactField.locator('input');
  const contactFieldMetrics = await firstContactField.evaluate((field) => ({
    fieldWidth: field.getBoundingClientRect().width,
    controlWidth: field.querySelector('input').getBoundingClientRect().width
  }));
  expect(
    contactFieldMetrics.controlWidth,
    'Le champ de saisie du formulaire public ne remplit pas sa colonne.'
  ).toBeGreaterThanOrEqual(contactFieldMetrics.fieldWidth - 2);
  await expect(firstContactControl).toHaveCSS('box-sizing', 'border-box');
  await expect(page.locator('.localcommerce-contact-form__submit')).toHaveCSS('min-height', '48px');

  const requestName = 'QA ' + testInfo.project.name;
  await page.getByLabel('Votre nom').fill(requestName);
  await page.getByLabel('Adresse e-mail').fill(testInfo.project.name + '@example.test');
  await page.getByLabel('Objet de votre demande').fill('Question sur un produit');
  await page.getByLabel('Votre message').fill('Je souhaite obtenir des informations sur ce produit de démonstration.');
  await page.getByRole('button', { name: 'Envoyer ma demande' }).click();

  await expect(page.locator('.localcommerce-contact-form__notice--success')).toContainText('Votre demande a bien été transmise au commerce.');
  await assertLocalCommerceFitsViewport(page);
  await page.screenshot({
    path: testInfo.outputPath('public-contact-form.png'),
    fullPage: true,
    animations: 'disabled'
  });

  await page.goto('/wp-admin/admin.php?page=localcommerce-inquiries');
  await expect(page.getByRole('heading', { name: 'Demandes clients' })).toBeVisible();

  let requestRow = page.locator('.lc-inquiries-table tbody tr').filter({ hasText: requestName }).first();
  await expect(requestRow).toBeVisible();
  await expect(requestRow.locator('td[data-label="Contact"]')).toBeVisible();
  if (testInfo.project.name.startsWith('mobile-')) {
    await expect(page.locator('.lc-inquiries-table')).toHaveCSS('display', 'block');
  }
  const statusForm = requestRow.locator('form').first();
  await statusForm.locator('select[name="inquiry_status"]').selectOption('in_progress');
  await statusForm.getByRole('button', { name: 'Enregistrer' }).click();

  await expect(page.getByText('Le statut de la demande a été mis à jour.')).toBeVisible();
  requestRow = page.locator('.lc-inquiries-table tbody tr').filter({ hasText: requestName }).first();

  const activityForm = requestRow.locator('form.lc-inquiry-activity-form');
  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(activityForm.getByRole('button', { name: 'Enregistrer le suivi' }));
    await expectMinimumTouchHeight(requestRow.locator('td[data-label="Action"] a'));
  }
  await activityForm.locator('textarea[name="inquiry_note"]').fill('Note interne ajoutée pendant la recette navigateur.');
  await activityForm.locator('input[name="inquiry_follow_up"]').fill('2027-01-15');
  await activityForm.getByRole('button', { name: 'Enregistrer le suivi' }).click();

  await expect(page.getByText('Le suivi de la demande a été enregistré.')).toBeVisible();
  requestRow = page.locator('.lc-inquiries-table tbody tr').filter({ hasText: requestName }).first();
  await requestRow.locator('details.lc-inquiry-notes > summary').click();
  await expect(requestRow.getByText('Note interne ajoutée pendant la recette navigateur.')).toBeVisible();
  await expect(requestRow.getByText(/À relancer le/)).toBeVisible();

  await captureScreen(page, testInfo, 'customer-requests.png');
});

test('stock : enregistrer une réception et vérifier le nouveau solde', async ({ page }, testInfo) => {
  await page.goto('/wp-admin/admin.php?page=localcommerce-stock');
  await expect(page.getByRole('heading', { name: 'Stock et mouvements' })).toBeVisible();
  const stockSearch = page.locator('[data-stock-search]');
  const stockStatus = page.locator('[data-stock-status-filter]');
  await expect(stockSearch).toBeVisible();
  await expect(stockStatus).toBeVisible();
  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(stockSearch);
    await expectMinimumTouchHeight(stockStatus);
  }

  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(page.locator('.lc-stock-page-header > .button'));
  }

  let productRow = page.locator('.lc-stock-products-table tbody tr').filter({ hasText: PRODUCT_TITLE }).first();
  await expect(productRow).toBeVisible();
  const stockBefore = Number((await productRow.locator('td[data-label="Stock actuel"]').innerText()).trim());
  expect(Number.isFinite(stockBefore)).toBeTruthy();
  await stockSearch.fill('terme-inexistant-localcommerce');
  await expect(productRow).toBeHidden();
  await expect(page.locator('[data-stock-product-empty]')).toBeVisible();
  await stockSearch.fill(PRODUCT_TITLE);
  await expect(productRow).toBeVisible();
  await expect(page.locator('[data-stock-product-results]')).toContainText('1 /');
  await stockSearch.fill('');
  await expect(productRow).toBeVisible();
  await expect(productRow.locator('td[data-label="Produit"]')).toBeVisible();
  if (testInfo.project.name.startsWith('mobile-')) {
    await expect(page.locator('.lc-stock-products-table')).toHaveCSS('display', 'block');
  }
  await productRow.locator('details > summary').click();

  const operationForm = productRow.locator('form.lc-stock-operation-form');
  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(operationForm.getByRole('button', { name: 'Enregistrer' }));
  }
  await operationForm.locator('select[name="stock_mode"]').selectOption('stock_in');
  await operationForm.locator('input[name="quantity"]').fill('2');
  await operationForm.locator('textarea[name="reason"]').fill('Réception de deux unités pendant la recette E2E.');
  await operationForm.getByRole('button', { name: 'Enregistrer' }).click();

  await expect(page).toHaveURL(/stock_status=updated/);
  await expect(page.getByText('Le stock a été mis à jour et le mouvement enregistré.')).toBeVisible();

  productRow = page.locator('.lc-stock-products-table tbody tr').filter({ hasText: PRODUCT_TITLE }).first();
  await expect(productRow.locator('td[data-label="Stock actuel"]')).toHaveText(String(stockBefore + 2));
  const movementTable = page.locator('.lc-stock-movements-table');
  await expect(movementTable.locator('tbody tr').first().locator('td[data-label="Mouvement"]')).toBeVisible();
  const movementSearch = page.locator('[data-stock-movement-search]');
  await movementSearch.fill('mouvement-inexistant-localcommerce');
  await expect(movementTable.locator('[data-stock-movement-row]').first()).toBeHidden();
  await movementSearch.fill(PRODUCT_TITLE);
  await expect(movementTable.locator('[data-stock-movement-row]').first()).toBeVisible();
  if (testInfo.project.name.startsWith('mobile-')) {
    await expect(movementTable).toHaveCSS('display', 'block');
  }
  await captureScreen(page, testInfo, 'stock.png');
});

test('ventes : calculer le total, enregistrer puis vérifier la ligne', async ({ page }, testInfo) => {
  await page.goto('/wp-admin/admin.php?page=localcommerce-sales');
  await expect(page.getByRole('heading', { name: 'Ventes et chiffre d’affaires' })).toBeVisible();

  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(page.locator('.lc-sales-admin .lc-page-header__actions > .button'));
    await expectMinimumTouchHeight(page.locator('.lc-sales-admin .lc-loss-filter button[type="submit"]'));
    await expectMinimumTouchHeight(page.locator('.lc-sales-admin .lc-loss-filter select'));
    await expectMinimumTouchHeight(page.locator('.lc-sale-form-card .submit .button'), 48);
  }

  await page.locator('#lc-sale-product').selectOption({ label: PRODUCT_TITLE });
  await page.locator('#lc-sale-quantity').fill('2');
  await page.locator('#lc-sale-unit-price').fill('3.50');
  await expect(page.locator('#lc-sale-estimated-total')).toContainText('7,00');

  const saleForm = page.locator('form').filter({ has: page.locator('#lc-sale-product') });
  await saleForm.getByRole('button', { name: 'Enregistrer la vente' }).click();

  await expect(page).toHaveURL(/sale_status=saved/);
  await expect(page.getByText('La vente a été enregistrée.')).toBeVisible();
  await expect(page.getByText('La quantité vendue a été retirée du stock.')).toBeVisible();

  const saleRow = page.locator('.lc-sales-table tbody tr').filter({ hasText: PRODUCT_TITLE }).first();
  await expect(saleRow).toBeVisible();
  await expect(saleRow.locator('td[data-label="Total"]')).toContainText(/7[.,]00\s*€/);
  if (testInfo.project.name.startsWith('mobile-')) {
    await expect(page.locator('.lc-sales-table')).toHaveCSS('display', 'block');
  }

  await captureScreen(page, testInfo, 'sales.png');
});

test('approvisionnement : créer une commande, réceptionner partiellement puis clôturer', async ({ page }, testInfo) => {
  await page.goto('/wp-admin/admin.php?page=localcommerce-stock');
  const stockRow = page.locator('.lc-stock-products-table tbody tr').filter({ hasText: PRODUCT_TITLE }).first();
  await expect(stockRow).toBeVisible();
  const stockBefore = Number((await stockRow.locator('td[data-label="Stock actuel"]').innerText()).trim());
  expect(Number.isFinite(stockBefore)).toBeTruthy();

  await page.goto('/wp-admin/admin.php?page=localcommerce-purchase-orders');
  await expect(page.getByRole('heading', { name: 'Commandes fournisseurs' })).toBeVisible();

  const supplierName = 'Fournisseur QA ' + testInfo.project.name;
  const createForm = page.locator('.lc-po-create form');
  await createForm.locator('input[name="supplier_name"]').fill(supplierName);
  await createForm.locator('input[name="supplier_email"]').fill('achats-' + testInfo.project.name + '@example.test');
  await createForm.locator('input[name="expected_delivery"]').fill('2027-01-20');

  const firstLine = createForm.locator('.lc-po-create-line').first();
  await firstLine.locator('select[name="product_id[]"]').selectOption({ label: PRODUCT_TITLE });
  await firstLine.locator('input[name="quantity[]"]').fill('4');
  await firstLine.locator('input[name="unit_cost[]"]').fill('2.35');

  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(createForm.getByRole('button', { name: 'Créer la commande' }));
    await expectMinimumTouchHeight(createForm.getByRole('button', { name: 'Ajouter un produit' }));
  }
  await createForm.getByRole('button', { name: 'Créer la commande' }).click();

  await expect(page).toHaveURL(/po_notice=created/);
  await expect(page.getByText('La commande fournisseur a été créée en brouillon.')).toBeVisible();

  let orderCard = page.locator('.lc-po-order').filter({ hasText: supplierName }).first();
  await expect(orderCard).toBeVisible();
  await expect(orderCard.locator('.lc-po-status')).toHaveText('Brouillon');
  await orderCard.getByRole('button', { name: 'Marquer comme envoyée' }).click();

  await expect(page).toHaveURL(/po_notice=sent/);
  orderCard = page.locator('.lc-po-order').filter({ hasText: supplierName }).first();
  await expect(orderCard.locator('.lc-po-status')).toHaveText('Envoyée');

  let receiptForm = orderCard.locator('.lc-po-receive-form');
  await expect(receiptForm).toBeVisible();
  await receiptForm.locator('input[name="receive_quantity"]').fill('2');
  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(receiptForm.getByRole('button', { name: 'Enregistrer la réception' }));
  }
  await receiptForm.getByRole('button', { name: 'Enregistrer la réception' }).click();

  await expect(page).toHaveURL(/po_notice=received/);
  orderCard = page.locator('.lc-po-order').filter({ hasText: supplierName }).first();
  await expect(orderCard.locator('.lc-po-status')).toHaveText('Partiellement reçue');
  await expect(orderCard).toContainText('2 reçues');

  receiptForm = orderCard.locator('.lc-po-receive-form');
  await receiptForm.locator('input[name="receive_quantity"]').fill('2');
  await receiptForm.getByRole('button', { name: 'Enregistrer la réception' }).click();

  await expect(page).toHaveURL(/po_notice=received/);
  orderCard = page.locator('.lc-po-order').filter({ hasText: supplierName }).first();
  await expect(orderCard.locator('.lc-po-status')).toHaveText('Entièrement reçue');
  await expect(orderCard.locator('.lc-po-receive-form')).toHaveCount(0);

  await page.goto('/wp-admin/admin.php?page=localcommerce-stock');
  const updatedStockRow = page.locator('.lc-stock-products-table tbody tr').filter({ hasText: PRODUCT_TITLE }).first();
  await expect(updatedStockRow.locator('td[data-label="Stock actuel"]')).toHaveText(String(stockBefore + 4));

  await page.goto('/wp-admin/admin.php?page=localcommerce-purchase-orders');
  orderCard = page.locator('.lc-po-order').filter({ hasText: supplierName }).first();
  await orderCard.locator('details.lc-po-receipts > summary').click();
  await expect(orderCard.getByText(/2 réception/)).toBeVisible();

  await captureScreen(page, testInfo, 'purchase-orders.png');
});

test('inventaires physiques : compter les produits et rapprocher les écarts', async ({ page }, testInfo) => {
  await page.goto('/wp-admin/admin.php?page=localcommerce-stock');
  const stockRow = page.locator('.lc-stock-products-table tbody tr').filter({ hasText: PRODUCT_TITLE }).first();
  await expect(stockRow).toBeVisible();
  const stockBefore = Number((await stockRow.locator('td[data-label="Stock actuel"]').innerText()).trim());
  expect(Number.isFinite(stockBefore)).toBeTruthy();

  await page.goto('/wp-admin/admin.php?page=localcommerce-inventory-alerts');
  await expect(page.getByRole('heading', { name: 'Alertes d’écart de stock' })).toBeVisible();
  const alertSettings = page.locator('.lc-inventory-alerts__settings form');
  await expect(page.locator('.lc-inventory-alerts__monitor-state')).toContainText('Surveillance activée');
  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(alertSettings.locator('input[name="threshold"]'));
    await expectMinimumTouchHeight(alertSettings.getByRole('button', { name: 'Enregistrer les règles' }));
  }
  await alertSettings.locator('input[name="enabled"]').check();
  await alertSettings.locator('input[name="threshold"]').fill('2');
  await alertSettings.getByRole('button', { name: 'Enregistrer les paramètres' }).click();
  await expect(page).toHaveURL(/alert_notice=saved/);
  await expect(page.getByText('Les paramètres des alertes ont été enregistrés.')).toBeVisible();

  await page.goto('/wp-admin/admin.php?page=localcommerce-inventories');
  await expect(page.getByRole('heading', { name: 'Inventaires physiques' })).toBeVisible();
  const createForm = page.locator('.lc-inventory-create form');
  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(createForm.getByRole('button', { name: 'Créer l’inventaire' }));
  }
  await createForm.getByRole('button', { name: 'Créer l’inventaire' }).click();

  await expect(page).toHaveURL(/inventory_notice=created/);
  let inventoryCard = page.locator('.lc-inventory-card').first();
  await expect(inventoryCard).toContainText(PRODUCT_TITLE);
  const inventorySearch = page.locator('[data-inventory-search]');
  const inventoryStatus = page.locator('[data-inventory-status-filter]');
  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(inventorySearch);
    await expectMinimumTouchHeight(inventoryStatus);
  }
  await inventorySearch.fill('terme-inexistant-localcommerce');
  await expect(inventoryCard).toBeHidden();
  await expect(page.locator('[data-inventory-empty]')).toBeVisible();
  await inventorySearch.fill(PRODUCT_TITLE);
  await expect(inventoryCard).toBeVisible();
  await expect(inventoryStatus).toHaveValue('all');
  await expect(page.locator('[data-inventory-results]')).toContainText('1 /');
  await inventorySearch.fill('');
  const countForm = inventoryCard.locator('.lc-inventory-count-form');
  const countInput = countForm.locator('input[name="counted_quantity"]');
  await countInput.fill(String(stockBefore + 3));
  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(countForm.getByRole('button', { name: 'Enregistrer' }));
  }
  await countForm.getByRole('button', { name: 'Enregistrer' }).click();

  await expect(page).toHaveURL(/inventory_notice=count_saved/);
  inventoryCard = page.locator('.lc-inventory-card').first();
  await expect(inventoryCard.locator('.lc-inventory-count-form input[name="counted_quantity"]')).toHaveValue(String(stockBefore + 3));
  await expect(inventoryCard.locator('.lc-inventory-alert')).toContainText('Alerte d’écart : +3');
  await page.goto('/wp-admin/admin.php?page=localcommerce-inventory-alerts');
  await expect(page.locator('[data-alert-active-count]')).toHaveText('1');
  const alertCard = page.locator('[data-alert-card]').filter({ hasText: PRODUCT_TITLE }).first();
  await expect(alertCard).toContainText('+3');
  await expect(alertCard).toContainText('2');
  await expect(alertCard).toContainText('À traiter');
  await expect(alertCard.locator('details.lc-inventory-alerts__events')).toContainText('Alerte déclenchée');
  const alertSearch = page.locator('[data-alert-search]');
  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(alertSearch);
    await expectMinimumTouchHeight(page.locator('#lc-inventory-alert-status'));
  }
  await alertSearch.fill('aucun-produit-correspondant');
  await expect(alertCard).toBeHidden();
  await expect(page.locator('[data-alert-no-results]')).toBeVisible();
  await expect(page.locator('[data-alert-search-status]')).toContainText('0 / 1');
  await alertSearch.fill(PRODUCT_TITLE);
  await expect(alertCard).toBeVisible();
  await expect(page.locator('[data-alert-no-results]')).toBeHidden();
  await expect(page.locator('[data-alert-search-status]')).toContainText('1 / 1');
  await page.goto('/wp-admin/admin.php?page=localcommerce-manager');
  await expect(page.locator('[data-inventory-alert-active-count] strong')).toHaveText('1');
  await page.goto('/wp-admin/admin.php?page=localcommerce-inventories');
  inventoryCard = page.locator('.lc-inventory-card').first();
  const finalizeForm = inventoryCard.locator('.lc-inventory-finalize-form');
  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(finalizeForm.getByRole('button', { name: 'Clôturer et appliquer les écarts' }));
  }
  await finalizeForm.getByRole('button', { name: 'Clôturer et appliquer les écarts' }).click();

  await expect(page).toHaveURL(/inventory_notice=completed/);
  await expect(page.getByText('Inventaire clôturé. Les écarts ont été intégrés au journal de stock.')).toBeVisible();

  await page.goto('/wp-admin/admin.php?page=localcommerce-stock');
  const updatedStockRow = page.locator('.lc-stock-products-table tbody tr').filter({ hasText: PRODUCT_TITLE }).first();
  await expect(updatedStockRow.locator('td[data-label="Stock actuel"]')).toHaveText(String(stockBefore + 3));
  await expect(page.locator('.lc-stock-movements-table tbody tr').first().locator('td[data-label="Mouvement"]')).toContainText('Ajustement');

  await page.goto('/wp-admin/admin.php?page=localcommerce-inventories');
  inventoryCard = page.locator('.lc-inventory-card').first();
  await expect(inventoryCard).toContainText('Écart appliqué : +3');
  await page.goto('/wp-admin/admin.php?page=localcommerce-inventory-alerts');
  await expect(page.locator('[data-alert-active-count]')).toHaveText('0');
  await expect(page.locator('[data-alert-card]').filter({ hasText: PRODUCT_TITLE }).first()).toContainText('Clôturée');

  await page.goto('/wp-admin/admin.php?page=localcommerce-inventories');
  inventoryCard = page.locator('.lc-inventory-card').first();
  const exportLink = inventoryCard.getByRole('link', { name: 'Exporter le CSV' });
  await expect(exportLink).toBeVisible();
  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(exportLink);
  }
  const [download] = await Promise.all([
    page.waitForEvent('download'),
    exportLink.click()
  ]);
  expect(download.suggestedFilename()).toMatch(/^localcommerce-inventaire-\d+-\d{4}-\d{2}-\d{2}-\d{6}\.csv$/);
  const downloadPath = await download.path();
  expect(downloadPath).toBeTruthy();
  const csv = await fs.readFile(downloadPath, 'utf8');
  expect(csv.startsWith('\uFEFF')).toBeTruthy();
  for (const column of ['Stock initial', 'Quantité comptée', 'Écart', 'Date du comptage', 'Date de rapprochement', 'Date de clôture']) {
    expect(csv).toContain(column);
  }
  expect(csv).toContain(PRODUCT_TITLE);
  expect(csv).toContain(`;\${stockBefore};\${stockBefore + 3};3;`);
  expect(csv).toContain('Rapproché');
  const csvDates = csv.match(/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/g) || [];
  expect(csvDates.length).toBeGreaterThanOrEqual(3);


  const globalExportForm = page.locator('.lc-inventory-export-all form');
  await expect(globalExportForm).toBeVisible();
  await globalExportForm.locator('input[name="date_from"]').fill('2000-01-01');
  await globalExportForm.locator('input[name="date_to"]').fill('2099-12-31');
  await globalExportForm.locator('select[name="status"]').selectOption('completed');
  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(globalExportForm.getByRole('button', { name: 'Exporter l’historique CSV' }));
  }
  const inventoryReference = `LC-INV-${inventoryCard.getAttribute('id').replace('lc-inventory-', '').padStart(6, '0')}`;
  const [globalDownload] = await Promise.all([
    page.waitForEvent('download'),
    globalExportForm.getByRole('button', { name: 'Exporter l’historique CSV' }).click()
  ]);
  expect(globalDownload.suggestedFilename()).toMatch(/^localcommerce-inventaires-globaux-\d{4}-\d{2}-\d{2}-\d{6}\.csv$/);
  const globalDownloadPath = await globalDownload.path();
  expect(globalDownloadPath).toBeTruthy();
  const globalCsv = await fs.readFile(globalDownloadPath, 'utf8');
  expect(globalCsv.startsWith('\uFEFF')).toBeTruthy();
  expect(globalCsv).toContain('Identifiant produit');
  expect(globalCsv).toContain(inventoryReference);
  expect(globalCsv).toContain(PRODUCT_TITLE);
  expect(globalCsv).toContain('Quantité comptée');
  expect(globalCsv).toContain('État de la ligne');


  const secondInventoryForm = page.locator('.lc-inventory-create form');
  await secondInventoryForm.getByRole('button', { name: 'Créer l’inventaire' }).click();
  await expect(page).toHaveURL(/inventory_notice=created/);
  let secondInventoryCard = page.locator('.lc-inventory-card').first();
  const secondCountForm = secondInventoryCard.locator('.lc-inventory-count-form');
  await secondCountForm.locator('input[name="counted_quantity"]').fill(String(stockBefore + 1));
  await secondCountForm.getByRole('button', { name: 'Enregistrer' }).click();
  await expect(page).toHaveURL(/inventory_notice=count_saved/);
  secondInventoryCard = page.locator('.lc-inventory-card').first();
  await secondInventoryCard.locator('.lc-inventory-finalize-form').getByRole('button', { name: 'Clôturer et appliquer les écarts' }).click();
  await expect(page).toHaveURL(/inventory_notice=completed/);

  const openInventoryForm = page.locator('.lc-inventory-create form');
  await openInventoryForm.getByRole('button', { name: 'Créer l’inventaire' }).click();
  await expect(page).toHaveURL(/inventory_notice=created/);
  const openInventoryCard = page.locator('.lc-inventory-card').first();
  await expect(openInventoryCard.locator('.lc-inventory-status')).toHaveText('En cours');

  const cancelledInventoryForm = page.locator('.lc-inventory-create form');
  await cancelledInventoryForm.getByRole('button', { name: 'Créer l’inventaire' }).click();
  await expect(page).toHaveURL(/inventory_notice=created/);
  const cancelledInventoryCard = page.locator('.lc-inventory-card').first();
  page.once('dialog', dialog => dialog.accept());
  await cancelledInventoryCard.getByRole('button', { name: 'Annuler cet inventaire' }).click();
  await expect(page).toHaveURL(/inventory_notice=cancelled/);
  await expect(page.locator('.lc-inventory-card').first().locator('.lc-inventory-status')).toHaveText('Annulé');

  const comparison = page.locator('[data-lc-inventory-comparison]');
  await expect(comparison).toBeVisible();
  const productOption = comparison.locator('[data-comparison-product] option').filter({ hasText: PRODUCT_TITLE }).first();
  await comparison.locator('[data-comparison-product]').selectOption(await productOption.getAttribute('value'));
  const periodControls = comparison.locator('.lc-inventory-comparison__period');
  const periodStatus = periodControls.locator('[data-comparison-period-status]');
  const statusFilter = comparison.locator('[data-comparison-status]');
  const dateFrom = periodControls.locator('[data-period-from]');
  const dateTo = periodControls.locator('[data-period-to]');
  const checkboxes = comparison.locator('[data-comparison-sessions] input[type="checkbox"]');
  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(periodControls.locator('[data-period-preset="30d"]'));
    await expectMinimumTouchHeight(periodControls.locator('[data-period-apply]'));
    await expectMinimumTouchHeight(statusFilter);
  }
  await periodControls.locator('[data-period-preset="30d"]').click();
  await expect(periodControls.locator('[data-period-preset="30d"]')).toHaveAttribute('aria-pressed', 'true');
  let visibleDates = await checkboxes.evaluateAll(nodes => nodes.map(node => node.dataset.date));
  expect(visibleDates.length).toBeGreaterThanOrEqual(2);
  const recentFrom = await dateFrom.inputValue();
  const recentTo = await dateTo.inputValue();
  expect(visibleDates.every(date => date >= recentFrom && date <= recentTo)).toBeTruthy();
  await expect(periodStatus).toContainText('inventaire(s)');
  await expect(periodStatus).toContainText('tous les statuts');
  await statusFilter.selectOption('open');
  await expect(checkboxes).toHaveCount(1);
  expect(await checkboxes.evaluateAll(nodes => nodes.map(node => node.dataset.status))).toEqual(['open']);
  await expect(periodStatus).toContainText('en cours');
  await statusFilter.selectOption('completed');
  await expect(checkboxes).toHaveCount(2);
  expect(await checkboxes.evaluateAll(nodes => nodes.map(node => node.dataset.status))).toEqual(['completed', 'completed']);
  await expect(periodStatus).toContainText('clôturés');
  await statusFilter.selectOption('cancelled');
  await expect(checkboxes).toHaveCount(1);
  expect(await checkboxes.evaluateAll(nodes => nodes.map(node => node.dataset.status))).toEqual(['cancelled']);
  await expect(periodStatus).toContainText('annulés');
  await statusFilter.selectOption('all');
  await expect(checkboxes).toHaveCount(4);
  const latestVisibleDate = visibleDates[visibleDates.length - 1];
  await dateFrom.fill(latestVisibleDate);
  await dateTo.fill(latestVisibleDate);
  await periodControls.locator('[data-period-apply]').click();
  visibleDates = await checkboxes.evaluateAll(nodes => nodes.map(node => node.dataset.date));
  expect(visibleDates.length).toBeGreaterThanOrEqual(1);
  expect(visibleDates.every(date => date === latestVisibleDate)).toBeTruthy();
  await dateFrom.fill('2099-12-31');
  await dateTo.fill('2099-12-31');
  await periodControls.locator('[data-period-apply]').click();
  await expect(checkboxes).toHaveCount(0);
  await expect(comparison.locator('[data-comparison-empty]')).toBeVisible();
  const comparisonExport = comparison.locator('[data-comparison-export]');
  await expect(comparisonExport).toBeDisabled();
  await periodControls.locator('[data-period-preset="all"]').click();
  await expect(periodControls.locator('[data-period-preset="all"]')).toHaveAttribute('aria-pressed', 'true');
  expect(await checkboxes.count()).toBeGreaterThanOrEqual(2);
  await comparison.locator('[data-comparison-select-all]').click();
  expect(await checkboxes.evaluateAll(nodes => nodes.every(node => node.checked))).toBeTruthy();
  await expect(comparisonExport).toBeEnabled();
  const comparisonRows = comparison.locator('[data-comparison-table] tbody tr');
  expect(await comparisonRows.count()).toBeGreaterThanOrEqual(2);
  await expect(comparison.locator('[data-chart-stock] svg')).toBeVisible();
  await expect(comparison.locator('[data-chart-delta] svg')).toBeVisible();
  expect(await comparison.locator('[data-chart-stock] svg polyline').count()).toBeGreaterThanOrEqual(2);
  expect(await comparison.locator('[data-chart-delta] svg rect').count()).toBeGreaterThanOrEqual(2);
  const deltaTexts = await comparisonRows.locator('td[data-column="delta"]').allTextContents();
  const expectedCumulative = deltaTexts.reduce((total, value) => total + (value.trim() === '—' ? 0 : Number.parseInt(value.replace(/\s/g, ''), 10)), 0);
  const cumulativeText = await comparisonRows.last().locator('td[data-column="cumulative"]').innerText();
  expect(Number.parseInt(cumulativeText.replace(/\s/g, ''), 10)).toBe(expectedCumulative);
  await expect(comparison.locator('[data-metric-sessions]')).toHaveText(String(await checkboxes.evaluateAll(nodes => nodes.filter(node => node.checked).length)));
  const [comparisonDownload] = await Promise.all([
    page.waitForEvent('download'),
    comparisonExport.click()
  ]);
  expect(comparisonDownload.suggestedFilename()).toMatch(/^comparaison-stock-\d+-\d{4}-\d{2}-\d{2}\.csv$/);
  const comparisonCsv = await fs.readFile(await comparisonDownload.path(), 'utf8');
  expect(comparisonCsv.charCodeAt(0)).toBe(0xFEFF);
  expect(comparisonCsv).toContain('Identifiant produit');
  expect(comparisonCsv).toContain(PRODUCT_TITLE);
  expect(comparisonCsv).toContain('Écart cumulé');
  expect(comparisonCsv.split(/\r?\n/).filter(Boolean)).toHaveLength(await comparisonRows.count() + 1);
  await captureScreen(page, testInfo, 'inventory.png');
});

