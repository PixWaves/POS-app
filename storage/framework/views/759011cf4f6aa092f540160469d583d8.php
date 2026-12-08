<?php
  $business = $business ?? null;
  $customerName = $customerName ?? 'Customer';
  $documentTitle = $documentTitle ?? 'Document';
  $documentNo = $documentNo ?? '';
  $amount = (float) ($amount ?? 0);
  $publicBaseUrl = rtrim((string) (env('APP_PUBLIC_URL') ?: config('app.url') ?: url('/')), '/');
  if (preg_match('/^https?:\/\/(127\.0\.0\.1|localhost)(:\d+)?$/i', $publicBaseUrl)) {
      $publicBaseUrl = 'https://app.ngpks.com';
  }
  $logoUrl = $logoUrl ?? (
      $business?->logo
          ? $publicBaseUrl . '/storage/' . ltrim($business->logo, '/')
          : $publicBaseUrl . '/assets/img/nextgen_pro.png'
  );
  $businessName = $business?->name ?: config('app.name');
  $businessEmail = $business?->email ?: config('mail.from.address');
  $businessPhone = $business?->phone ?: '';
  $currencySymbol = $business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title><?php echo e($documentTitle); ?></title>
</head>
<body style="margin:0; padding:0; background:#f4f6fb; font-family:Arial, sans-serif; color:#222;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f6fb; padding:28px 0;">
    <tr>
      <td align="center">
        <table role="presentation" width="620" cellspacing="0" cellpadding="0" style="max-width:620px; width:100%; background:#ffffff; border:1px solid #e6e9f0; border-radius:14px; overflow:hidden;">
          <tr>
            <td style="background:#ffffff; padding:24px 28px; border-bottom:1px solid #edf0f5;">
              <table width="100%" cellspacing="0" cellpadding="0">
                <tr>
                  <td style="vertical-align:middle;">
                    <img src="<?php echo e($logoUrl); ?>" alt="<?php echo e($businessName); ?>" style="max-height:64px; max-width:180px;">
                  </td>
                  <td align="right" style="font-size:13px; color:#667085; vertical-align:middle;">
                    <strong style="display:block; color:#101828; font-size:15px;"><?php echo e($businessName); ?></strong>
                    <?php if($businessPhone): ?>
                      <span><?php echo e($businessPhone); ?></span><br>
                    <?php endif; ?>
                    <span><?php echo e($businessEmail); ?></span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="padding:30px 28px;">
              <p style="margin:0 0 14px; font-size:16px;">Dear <?php echo e($customerName); ?>,</p>
              <h2 style="margin:0 0 12px; font-size:24px; color:#101828;"><?php echo e($documentTitle); ?> <?php echo e($documentNo); ?></h2>
              <p style="margin:0 0 22px; line-height:1.6; color:#475467;">
                Please find the attached <?php echo e(strtolower($documentTitle)); ?> for your reference.
              </p>
              <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse; margin:0 0 24px;">
                <tr>
                  <td style="padding:12px 14px; background:#f9fafb; border:1px solid #eaecf0; color:#667085;">Document No</td>
                  <td style="padding:12px 14px; border:1px solid #eaecf0; font-weight:bold;"><?php echo e($documentNo ?: '-'); ?></td>
                </tr>
                <tr>
                  <td style="padding:12px 14px; background:#f9fafb; border:1px solid #eaecf0; color:#667085;">Amount</td>
                  <td style="padding:12px 14px; border:1px solid #eaecf0; font-weight:bold;"><?php echo e($currencySymbol); ?> <?php echo e(number_format($amount, 2)); ?></td>
                </tr>
              </table>
              <p style="margin:0; line-height:1.6; color:#475467;">
                Regards,<br>
                <strong><?php echo e($businessName); ?></strong>
              </p>
            </td>
          </tr>
          <tr>
            <td style="padding:18px 28px; background:#f9fafb; border-top:1px solid #edf0f5; color:#667085; font-size:12px; text-align:center;">
              This is an automated email. Please do not reply to this message.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/emails/document-mail.blade.php ENDPATH**/ ?>