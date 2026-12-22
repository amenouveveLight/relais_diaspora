import express from 'express';
import rateLimit from 'express-rate-limit';
import crypto from 'crypto';
import { v4 as uuidv4 } from 'uuid';

const app = express();
const PORT = process.env.PSP_PORT || 3000;
const PSP_SECRET = process.env.PSP_SECRET;

if (!PSP_SECRET) {
  console.error('ERROR: PSP_SECRET environment variable is required');
  process.exit(1);
}

app.use(express.json());

// Healthcheck endpoint
app.get('/api/v1/health', (req, res) => {
  res.json({ status: 'healthy' });
});

// Rate limiting for payment initialization
const paymentLimiter = rateLimit({
  windowMs: 60 * 1000, // 1 minute
  max: 100, // 100 requests per minute
  message: { error: 'Too many payment requests' },
});

// Payment initialization endpoint
app.post('/api/v1/payment/init', paymentLimiter, (req, res) => {
  const { reference, amount, currency, callback_url } = req.body;

  if (!reference || !amount || !callback_url) {
    return res.status(400).json({ error: 'Missing required fields' });
  }

  const pspTransactionId = `psp_${uuidv4()}`;
  const redirectUrl = `https://simulator.psp.example.com/pay/${pspTransactionId}`;

  // Store payment data for webhook simulation
  payments.set(pspTransactionId, {
    reference,
    amount,
    currency,
    callback_url,
    status: 'pending',
    createdAt: Date.now(),
  });

  // Simulate webhook events based on reference prefix
  simulateWebhookEvents(pspTransactionId, reference, callback_url);

  res.json({
    psp_transaction_id: pspTransactionId,
    redirect_url: redirectUrl,
    status: 'pending',
  });
});

// In-memory storage for payments (for webhook simulation)
const payments = new Map();

// Simulate webhook events based on reference prefix
function simulateWebhookEvents(pspTransactionId, reference, callbackUrl) {
  const payment = payments.get(pspTransactionId);

  if (reference.startsWith('success-')) {
    // Success scenario: FONDS_CONFIRMES → VERSEMENT_CONFIRME
    setTimeout(() => {
      sendWebhook(callbackUrl, {
        event_id: uuidv4(),
        type: 'FONDS_CONFIRMES',
        psp_transaction_id: pspTransactionId,
        reference,
        amount: payment.amount,
        timestamp: Date.now(),
      });
    }, 2000);

    setTimeout(() => {
      sendWebhook(callbackUrl, {
        event_id: uuidv4(),
        type: 'VERSEMENT_CONFIRME',
        psp_transaction_id: pspTransactionId,
        reference,
        amount: payment.amount,
        timestamp: Date.now(),
      });
    }, 4000);

  } else if (reference.startsWith('fail-')) {
    // Failure scenario: FONDS_REFUSES
    setTimeout(() => {
      sendWebhook(callbackUrl, {
        event_id: uuidv4(),
        type: 'FONDS_REFUSES',
        psp_transaction_id: pspTransactionId,
        reference,
        amount: payment.amount,
        timestamp: Date.now(),
      });
    }, 2000);

  } else if (reference.startsWith('delay-')) {
    // Delay scenario: FONDS_CONFIRMES → (5s delay) → VERSEMENT_CONFIRME
    setTimeout(() => {
      sendWebhook(callbackUrl, {
        event_id: uuidv4(),
        type: 'FONDS_CONFIRMES',
        psp_transaction_id: pspTransactionId,
        reference,
        amount: payment.amount,
        timestamp: Date.now(),
      });
    }, 2000);

    setTimeout(() => {
      sendWebhook(callbackUrl, {
        event_id: uuidv4(),
        type: 'VERSEMENT_CONFIRME',
        psp_transaction_id: pspTransactionId,
        reference,
        amount: payment.amount,
        timestamp: Date.now(),
      });
    }, 7000); // 5s delay after FONDS_CONFIRMES

  } else if (reference.startsWith('reject-')) {
    // Reject scenario: FONDS_CONFIRMES → FONDS_REFUSES
    setTimeout(() => {
      sendWebhook(callbackUrl, {
        event_id: uuidv4(),
        type: 'FONDS_CONFIRMES',
        psp_transaction_id: pspTransactionId,
        reference,
        amount: payment.amount,
        timestamp: Date.now(),
      });
    }, 2000);

    setTimeout(() => {
      sendWebhook(callbackUrl, {
        event_id: uuidv4(),
        type: 'FONDS_REFUSES',
        psp_transaction_id: pspTransactionId,
        reference,
        amount: payment.amount,
        timestamp: Date.now(),
      });
    }, 4000);

  } else {
    // Default: success scenario
    setTimeout(() => {
      sendWebhook(callbackUrl, {
        event_id: uuidv4(),
        type: 'FONDS_CONFIRMES',
        psp_transaction_id: pspTransactionId,
        reference,
        amount: payment.amount,
        timestamp: Date.now(),
      });
    }, 2000);

    setTimeout(() => {
      sendWebhook(callbackUrl, {
        event_id: uuidv4(),
        type: 'VERSEMENT_CONFIRME',
        psp_transaction_id: pspTransactionId,
        reference,
        amount: payment.amount,
        timestamp: Date.now(),
      });
    }, 4000);
  }
}

// Send webhook to callback URL
async function sendWebhook(callbackUrl, payload) {
  const timestamp = Date.now();
  const body = JSON.stringify(payload);
  const signature = crypto
    .createHmac('sha256', PSP_SECRET)
    .update(`${timestamp}.${body}`)
    .digest('hex');

  try {
    const response = await fetch(callbackUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-PSP-Signature': signature,
        'X-PSP-Timestamp': timestamp.toString(),
      },
      body,
    });

    if (!response.ok) {
      console.error(`Webhook failed: ${response.status} ${response.statusText}`);
    } else {
      console.log(`Webhook sent successfully: ${payload.type} for ${payload.psp_transaction_id}`);
    }
  } catch (error) {
    console.error(`Webhook error: ${error.message}`);
  }
}

app.listen(PORT, '0.0.0.0', () => {
  console.log(`PSP Simulator listening on port ${PORT}`);
});
