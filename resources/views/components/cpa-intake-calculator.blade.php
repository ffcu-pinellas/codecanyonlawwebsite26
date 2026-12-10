<section class="cpa-intake-calculator-section py-5" style="background: linear-gradient(180deg, #0b1120 0%, #0f172a 100%); color: #f8fafc; border-top: 1px solid rgba(255,255,255,0.06); border-bottom: 1px solid rgba(255,255,255,0.06);">
    <div class="container">
        <div class="text-center mb-5">
            <span class="badge badge-warning text-dark font-weight-bold px-3 py-2 text-uppercase" style="letter-spacing: 1px; font-size: 11px;">Instant Case Assessment</span>
            <h2 class="font-weight-bold mt-2 text-white">Free Confidential Tax &amp; Legal Help — Quick Check</h2>
            <p class="text-muted mx-auto" style="max-width: 650px;">Answer 3 quick questions (under 60 seconds). Our CPA &amp; Law Firm team — CPAs and Attorneys together — will tell you your options and the best next step, privately and with no obligation.</p>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card bg-dark border-secondary shadow-lg" style="border-radius: 16px; overflow: hidden; border: 1px solid #334155;">
                    <!-- Stepper Header -->
                    <div class="p-3 bg-black border-bottom border-secondary d-flex justify-content-around text-center" id="calcStepperHeader">
                        <div class="step-indicator active font-weight-bold small text-warning" data-step="1">
                            <span class="badge badge-pill badge-warning mr-1">1</span> Your Issue
                        </div>
                        <div class="step-indicator text-muted font-weight-bold small" data-step="2">
                            <span class="badge badge-pill badge-secondary mr-1">2</span> Amount Involved
                        </div>
                        <div class="step-indicator text-muted font-weight-bold small" data-step="3">
                            <span class="badge badge-pill badge-secondary mr-1">3</span> How Urgent?
                        </div>
                        <div class="step-indicator text-muted font-weight-bold small" data-step="4">
                            <span class="badge badge-pill badge-secondary mr-1">4</span> Your Details
                        </div>
                    </div>

                    <form action="{{ route('store-appointment') }}" method="POST" id="cpaIntakeForm">
                        @csrf
                        <div class="card-body p-4 p-md-5">

                            <!-- STEP 1 -->
                            <div class="calc-step-panel active" id="stepPanel1">
                                <h5 class="text-light mb-3 font-weight-bold"><i class="fas fa-balance-scale mr-2 text-warning"></i> What do you need help with?</h5>
                                <p class="text-muted small mb-3">Pick the closest one — you can tell us more at the end.</p>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="service_type" value="IRS Tax Audit Defense & Investigation" checked>
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-warning mb-1 font-weight-bold">IRS or State Tax Audit</h6>
                                                <p class="small text-muted mb-0">You got an audit notice or a letter from the IRS/state (like a CP2000 letter) and need help responding.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="service_type" value="Unfiled Returns & Back Taxes Debt Relief">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-warning mb-1 font-weight-bold">Back Taxes or Unfiled Tax Returns</h6>
                                                <p class="small text-muted mb-0">You missed filing one or more years, or owe back taxes and want penalties reduced or a settlement/payment plan.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="service_type" value="Business Payroll & 941 Trust Fund Taxes">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-warning mb-1 font-weight-bold">Business Payroll Tax Problems</h6>
                                                <p class="small text-muted mb-0">Your business has payroll tax (Form 941) problems, penalties, or a business tax audit.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="service_type" value="Corporate Asset Protection & Escrow Retainer">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-warning mb-1 font-weight-bold">Protecting Assets & Trust Money</h6>
                                                <p class="small text-muted mb-0">You need help protecting business or personal assets, a partner dispute, or money held safely in a legal trust account.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="service_type" value="State Tax Audit, Sales Tax & Franchise Tax">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-warning mb-1 font-weight-bold">State Tax Problem</h6>
                                                <p class="small text-muted mb-0">A state tax audit, a sales tax bill, or a franchise tax issue.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="service_type" value="Tax Lien or Levy Release & Payment Plan">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-warning mb-1 font-weight-bold">Tax Lien, Bank Levy, or Wage Garnishment</h6>
                                                <p class="small text-muted mb-0">The IRS/state put a lien on your property, froze a bank account, or is taking money from your paycheck.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="service_type" value="Innocent Spouse / Joint Tax Liability Relief">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-warning mb-1 font-weight-bold">Tax Debt From a Spouse or Ex-Spouse</h6>
                                                <p class="small text-muted mb-0">You are being charged for a joint tax return your spouse or ex-spouse mishandled.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="service_type" value="Other">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-warning mb-1 font-weight-bold">✏️ Other — Please Describe</h6>
                                                <p class="small text-muted mb-0">Your situation doesn't fit above? Choose this and tell us in your own words.</p>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <div class="form-group mb-3 d-none" id="serviceTypeOtherWrap">
                                    <label class="small text-light">Please tell us about your issue</label>
                                    <input type="text" name="service_type_other" class="form-control bg-black text-white border-secondary" placeholder="e.g. I got a letter about tax year 2022 and I don't understand it">
                                </div>
                                <div class="text-right mt-3">
                                    <button type="button" class="btn btn-warning font-weight-bold px-4 next-step-btn" data-next="2">Next Step <i class="fas fa-arrow-right ml-1"></i></button>
                                </div>
                            </div>

                            <!-- STEP 2 -->
                            <div class="calc-step-panel d-none" id="stepPanel2">
                                <h5 class="text-light mb-3 font-weight-bold"><i class="fas fa-dollar-sign mr-2 text-warning"></i> About how much tax do you owe or is in dispute?</h5>
                                <p class="text-muted small mb-3">A rough range is fine — you don't need exact figures, and “Not sure” is OK.</p>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="amount_bracket" value="Under $10,000" checked>
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-white mb-1 font-weight-bold">Under $10,000</h6>
                                                <p class="small text-muted mb-0">A small balance or a single notice/letter.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="amount_bracket" value="$10,000 – $25,000">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-white mb-1 font-weight-bold">$10,000 – $25,000</h6>
                                                <p class="small text-muted mb-0">About one or two tax years of personal taxes.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="amount_bracket" value="$25,000 – $50,000">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-white mb-1 font-weight-bold">$25,000 – $50,000</h6>
                                                <p class="small text-muted mb-0">Personal taxes, a state tax lien, or a basic audit.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="amount_bracket" value="$50,000 – $100,000">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-white mb-1 font-weight-bold">$50,000 – $100,000</h6>
                                                <p class="small text-muted mb-0">Several years owed, or you are on an IRS payment plan.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="amount_bracket" value="$100,000 – $250,000">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-white mb-1 font-weight-bold">$100,000 – $250,000</h6>
                                                <p class="small text-muted mb-0">Large back taxes — an IRS officer may already be assigned.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="amount_bracket" value="$250,000 – $500,000">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-white mb-1 font-weight-bold">$250,000 – $500,000</h6>
                                                <p class="small text-muted mb-0">Business payroll taxes or multi-year business audits.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="amount_bracket" value="$500,000 – $1,000,000">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-white mb-1 font-weight-bold">$500,000 – $1,000,000</h6>
                                                <p class="small text-muted mb-0">Serious business or personal tax liabilities.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="amount_bracket" value="$1,000,000 – $5,000,000">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-white mb-1 font-weight-bold">$1,000,000 – $5,000,000</h6>
                                                <p class="small text-muted mb-0">A large business or high-value case, possibly in Tax Court.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="amount_bracket" value="$5,000,000+">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-white mb-1 font-weight-bold">$5,000,000+</h6>
                                                <p class="small text-muted mb-0">A complex, high-value case (lawsuits, foreign accounts, etc.).</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="amount_bracket" value="Unsure / Prefer to Discuss">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-white mb-1 font-weight-bold">Not sure yet</h6>
                                                <p class="small text-muted mb-0">That's fine — we'll figure out the amount together on the call.</p>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <div class="form-group mb-3 d-none" id="amountOtherWrap">
                                    <label class="small text-light">If you have a rough figure, type it here (optional)</label>
                                    <input type="text" name="amount_bracket_other" class="form-control bg-black text-white border-secondary" placeholder="e.g. About $75,000 total for 2021–2023">
                                </div>
                                <div class="d-flex justify-content-between mt-3">
                                    <button type="button" class="btn btn-outline-secondary prev-step-btn" data-prev="1"><i class="fas fa-arrow-left mr-1"></i> Back</button>
                                    <button type="button" class="btn btn-warning font-weight-bold px-4 next-step-btn" data-next="3">Next Step <i class="fas fa-arrow-right ml-1"></i></button>
                                </div>
                            </div>

                            <!-- STEP 3 -->
                            <div class="calc-step-panel d-none" id="stepPanel3">
                                <h5 class="text-light mb-3 font-weight-bold"><i class="fas fa-exclamation-triangle mr-2 text-warning"></i> Is anything urgent happening right now?</h5>
                                <p class="text-muted small mb-3">This helps us prioritize your case. Deadlines matter, so pick the closest match.</p>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="urgency" value="Critical: Active Bank Levy or Wage Garnishment" checked>
                                            <div class="card-content p-3 border border-danger rounded bg-dark">
                                                <h6 class="text-danger mb-1 font-weight-bold">🚨 Yes — bank account frozen or wages being taken</h6>
                                                <p class="small text-muted mb-0">We need to act fast to try to stop IRS collection (ideally within 48 hours).</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="urgency" value="Notice Received: Deadline in 30 Days">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-warning mb-1 font-weight-bold">⚠️ I got an IRS letter with a deadline</h6>
                                                <p class="small text-muted mb-0">A notice of deficiency or 30-day letter — there is a legal deadline to reply or appeal.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="urgency" value="Revenue Officer Assigned or Field Visit Scheduled">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-warning mb-1 font-weight-bold">👔 An IRS officer has been assigned to me</h6>
                                                <p class="small text-muted mb-0">A revenue officer is handling my case, or a visit/meeting is scheduled.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="urgency" value="Proactive: Voluntary Compliance & Audit Preparation">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-info mb-1 font-weight-bold">📋 No emergency — I want to get compliant</h6>
                                                <p class="small text-muted mb-0">No collections right now. I want to file missing returns or prepare before an audit.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="urgency" value="Currently in Installment Agreement / Payment Plan">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-info mb-1 font-weight-bold">💳 I'm already on a payment plan</h6>
                                                <p class="small text-muted mb-0">I have an IRS payment plan but fell behind, or I need better terms.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="calc-choice-card">
                                            <input type="radio" name="urgency" value="Other / Confidential Review">
                                            <div class="card-content p-3 border border-secondary rounded">
                                                <h6 class="text-white mb-1 font-weight-bold">🔒 Something else / I'd rather discuss privately</h6>
                                                <p class="small text-muted mb-0">A confidential first review with our CPAs &amp; Attorneys.</p>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <div class="form-group mb-3 d-none" id="urgencyOtherWrap">
                                    <label class="small text-light">Please tell us what's happening (optional)</label>
                                    <input type="text" name="urgency_other" class="form-control bg-black text-white border-secondary" placeholder="e.g. The IRS wants to meet next week about 2021 taxes">
                                </div>
                                <div class="d-flex justify-content-between mt-3">
                                    <button type="button" class="btn btn-outline-secondary prev-step-btn" data-prev="2"><i class="fas fa-arrow-left mr-1"></i> Back</button>
                                    <button type="button" class="btn btn-warning font-weight-bold px-4 next-step-btn" data-next="4">Final Step: Get My Free Assessment <i class="fas fa-arrow-right ml-1"></i></button>
                                </div>
                            </div>

                            <!-- STEP 4 -->
                            <div class="calc-step-panel d-none" id="stepPanel4">
                                <h5 class="text-light mb-2 font-weight-bold"><i class="fas fa-user-shield mr-2 text-warning"></i> Your details (kept private)</h5>
                                <p class="text-muted small mb-4">We only use this to contact you about your assessment. Nothing is shared with anyone else.</p>

                                <div class="form-row">
                                    <div class="col-md-6 mb-3">
                                        <label class="small text-light">Your full name *</label>
                                        <input type="text" name="name" class="form-control bg-black text-white border-secondary" required placeholder="e.g. Johnathan Davis or Apex Holdings LLC">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="small text-light">Phone number *</label>
                                        <input type="tel" name="phone" class="form-control bg-black text-white border-secondary" required placeholder="(555) 000-0000">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="col-md-6 mb-3">
                                        <label class="small text-light">Email address *</label>
                                        <input type="email" name="email" class="form-control bg-black text-white border-secondary" required placeholder="name@domain.com">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="small text-light">Preferred date &amp; time for our call (optional)</label>
                                        <input type="datetime-local" name="date" class="form-control bg-black text-white border-secondary" value="{{ now()->addDay()->format('Y-m-d\T10:00') }}">
                                    </div>
                                </div>

                                <div class="form-group mb-4">
                                    <label class="small text-light">Anything else we should know? (optional)</label>
                                    <textarea name="description" class="form-control bg-black text-white border-secondary" rows="3" placeholder="Example: 'I got a CP2000 letter', 'Tax years 2021–2023 not filed', or any question for our CPA &amp; Attorney team..."></textarea>
                                </div>

                                <div class="d-flex justify-content-between align-items-center">
                                    <button type="button" class="btn btn-outline-secondary prev-step-btn" data-prev="3"><i class="fas fa-arrow-left mr-1"></i> Back</button>
                                    <div class="text-right">
                                        <button type="submit" class="btn btn-warning btn-lg font-weight-bold px-4" style="box-shadow: 0 4px 15px rgba(245, 158, 11, 0.4);">
                                            <i class="fas fa-paper-plane mr-1"></i> Send My Free Assessment
                                        </button>
                                        <p class="small text-muted mt-2 mb-0">100% confidential. No spam, no obligation.</p>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    .calc-choice-card {
        display: block;
        cursor: pointer;
        margin-bottom: 0;
    }
    .calc-choice-card input[type="radio"] {
        display: none;
    }
    .calc-choice-card .card-content {
        transition: all 0.2s ease;
        background: #111827;
        height: 100%;
    }
    .calc-choice-card input[type="radio"]:checked + .card-content {
        border-color: #f59e0b !important;
        background: rgba(245, 158, 11, 0.08);
        box-shadow: 0 0 15px rgba(245, 158, 11, 0.2);
    }
    .step-indicator {
        transition: color 0.3s ease;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var steps = [1, 2, 3, 4];

        function showStep(targetStep) {
            steps.forEach(function (s) {
                var panel = document.getElementById('stepPanel' + s);
                var ind = document.querySelector('.step-indicator[data-step="' + s + '"]');
                if (panel) {
                    if (s === targetStep) {
                        panel.classList.remove('d-none');
                        panel.classList.add('active');
                    } else {
                        panel.classList.add('d-none');
                        panel.classList.remove('active');
                    }
                }
                if (ind) {
                    var badge = ind.querySelector('.badge');
                    if (s === targetStep) {
                        ind.className = 'step-indicator active font-weight-bold small text-warning';
                        if (badge) badge.className = 'badge badge-pill badge-warning mr-1';
                    } else if (s < targetStep) {
                        ind.className = 'step-indicator font-weight-bold small text-success';
                        if (badge) badge.className = 'badge badge-pill badge-success mr-1';
                    } else {
                        ind.className = 'step-indicator text-muted font-weight-bold small';
                        if (badge) badge.className = 'badge badge-pill badge-secondary mr-1';
                    }
                }
            });
        }

        document.querySelectorAll('.next-step-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var next = parseInt(this.getAttribute('data-next'));
                showStep(next);
            });
        });

        document.querySelectorAll('.prev-step-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var prev = parseInt(this.getAttribute('data-prev'));
                showStep(prev);
            });
        });

        // Show the free-text box only when its "Other" / "Not sure" option is picked
        function bindOtherToggle(name, wrapId, matchValues) {
            var wrap = document.getElementById(wrapId);
            if (!wrap) return;
            function update() {
                var sel = document.querySelector('input[name="' + name + '"]:checked');
                var show = !!sel && matchValues.indexOf(sel.value) > -1;
                wrap.classList.toggle('d-none', !show);
            }
            document.querySelectorAll('input[name="' + name + '"]').forEach(function (r) {
                r.addEventListener('change', update);
            });
            update();
        }

        bindOtherToggle('service_type', 'serviceTypeOtherWrap', ['Other']);
        bindOtherToggle('amount_bracket', 'amountOtherWrap', ['Unsure / Prefer to Discuss']);
        bindOtherToggle('urgency', 'urgencyOtherWrap', ['Other / Confidential Review']);
    });
</script>
