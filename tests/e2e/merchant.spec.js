const { test, expect } = require('@playwright/test');

const PRODUCT_TITLE = 'Produit E2E LocalCommerce';
const CONTACT_PAGE_ID = process.env.LC_E2E_CONTACT_PAGE_ID;

async function signInAsAdmin(page) {
  await page.goto('/wp-login.php');
  await page.locator('#user_login').fill('admin');
  await page.locator('#user_pass').fill('password');
  await page.locator('#wp-submit').click();
  await expect(page).toHaveURL(/\/wp-admin\//);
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

  if (testInfo.project.name.startsWith('mobile-')) {
    await expectMinimumTouchHeight(page.locator('.lc-stock-page-header > .button'));
  }

  let productRow = page.locator('.lc-stock-products-table tbody tr').filter({ hasText: PRODUCT_TITLE }).first();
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
  await expect(productRow.locator('td[data-label="Stock actuel"]')).toHaveText('7');
  const movementTable = page.locator('.lc-stock-movements-table');
  await expect(movementTable.locator('tbody tr').first().locator('td[data-label="Mouvement"]')).toBeVisible();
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
