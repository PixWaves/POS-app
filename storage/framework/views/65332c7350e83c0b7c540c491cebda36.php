<?php
  $finalTermsText = $finalTermsText ?? $defaultTerms ?? null;
?>

<?php if(!empty($finalTermsText)): ?>
  <div class="page-break" style="page-break-before: always;"></div>

  <table style="width:100%; border-collapse:collapse; border:1px solid #000;">
    <thead>
      <tr>
        <th style="border:1px solid #000; background:#f3f3f3; padding:8px; text-align:left; font-size:14px;">
          Terms and Conditions
        </th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td style="border:1px solid #000; padding:10px 12px; line-height:1.6;">
          <?php echo nl2br(e($finalTermsText)); ?>

        </td>
      </tr>
    </tbody>
  </table>
<?php endif; ?>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/documents/partials/final-terms.blade.php ENDPATH**/ ?>