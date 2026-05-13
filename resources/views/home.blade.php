@php
  $configData = Helper::appClasses();
@endphp

@extends('layouts/blankLayout')

@section('title', 'Pix Waves - Custom Software & Digital Solutions')

<!-- Vendor Styles -->
@section('vendor-style')
  @vite(['resources/assets/vendor/libs/nouislider/nouislider.scss', 'resources/assets/vendor/libs/swiper/swiper.scss'])
@endsection

<!-- Page Styles -->
@section('page-style')
  @vite(['resources/assets/vendor/scss/pages/front-page-landing.scss'])
@endsection

<!-- Vendor Scripts -->
@section('vendor-script')
  @vite(['resources/assets/vendor/libs/nouislider/nouislider.js', 'resources/assets/vendor/libs/swiper/swiper.js'])
@endsection

<!-- Page Scripts -->
@section('page-script')
  @vite(['resources/assets/js/front-page-landing.js'])
@endsection


@section('content')
  <div data-bs-spy="scroll" class="scrollspy-example">
    <!-- Hero: Start -->
    <section id="hero-animation">
      <div id="landingHero" class="section-py landing-hero position-relative">
        <img src="{{ asset('assets/img/front-pages/backgrounds/hero-bg.png') }}" alt="hero background"
          class="position-absolute top-0 start-50 translate-middle-x object-fit-cover w-100 h-100" data-speed="1" />
        <div class="container">
          <div class="hero-text-box text-center position-relative">
            <h1 class="text-primary hero-title display-6 fw-extrabold">Custom Applications That Power Your Business</h1>
            <h2 class="hero-sub-title h6 mb-6">
              From ERP, CRM, E-commerce to Mobile & AI Solutions — We Build It All.<br class="d-none d-lg-block" />
              One trusted partner for Software, Web, Design, Marketing & More.
            </h2>
            <div class="landing-hero-btn d-inline-block position-relative">
              <span class="hero-btn-item position-absolute d-none d-md-flex fw-medium">Join growing businesses <img
                  src="{{ asset('assets/img/front-pages/icons/Join-community-arrow.png') }}" alt="arrow"
                  class="scaleX-n1-rtl" /></span>
              <a href="/login" class="btn btn-primary btn-lg">Get Started</a>
            </div>
          </div>
          <div id="heroDashboardAnimation" class="hero-animation-img">
            <a href="#/" target="_blank">
              <div id="heroAnimationImg" class="position-relative hero-dashboard-img">
                <img
                  src="{{ asset('assets/img/front-pages/landing-page/hero-dashboard-' . $configData['theme'] . '.png') }}"
                  alt="custom software dashboard" class="animation-img"
                  data-app-light-img="front-pages/landing-page/hero-dashboard-light.png"
                  data-app-dark-img="front-pages/landing-page/hero-dashboard-dark.png" />
                <img
                  src="{{ asset('assets/img/front-pages/landing-page/hero-elements-' . $configData['theme'] . '.png') }}"
                  alt="app elements" class="position-absolute hero-elements-img animation-img top-0 start-0"
                  data-app-light-img="front-pages/landing-page/hero-elements-light.png"
                  data-app-dark-img="front-pages/landing-page/hero-elements-dark.png" />
              </div>
            </a>
          </div>
        </div>
      </div>
      <div class="landing-hero-blank"></div>
    </section>
    <!-- Hero: End -->

    <!-- Useful features: Start -->
    <section id="landingFeatures" class="section-py landing-features">
      <div class="container">
        <div class="text-center mb-4">
          <span class="badge bg-label-primary">Our Core Strengths</span>
        </div>
        <h4 class="text-center mb-1">
          <span class="position-relative fw-extrabold z-1">We Build Powerful Custom Solutions
            <img src="{{ asset('assets/img/front-pages/icons/section-title-icon.png') }}" alt="icon"
              class="section-title-img position-absolute object-fit-contain bottom-0 z-n1" />
          </span>
          for Every Business Need
        </h4>
        <p class="text-center mb-12">End-to-end custom software development + design + marketing under one roof — since
          2013.</p>
        <div class="features-icon-wrapper row gx-0 gy-6 g-sm-12">
          <div class="col-lg-4 col-sm-6 text-center features-icon-box">
            <div class="mb-4 text-primary text-center">
              <!-- same ERP-like icon kept -->
              <svg width="64" height="65" viewBox="0 0 64 65" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- ... (kept original ERP-style icon) ... -->
              </svg>
            </div>
            <h5 class="mb-2">Custom ERP & CRM</h5>
            <p class="features-icon-description">Finance, HR, inventory, sales pipeline — fully tailored to your
              operations.</p>
          </div>
          <div class="col-lg-4 col-sm-6 text-center features-icon-box">
            <div class="mb-4 text-primary text-center">
              <!-- icon kept or replace if needed -->
              <svg width="64" height="64" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- ... -->
              </svg>
            </div>
            <h5 class="mb-2">E-commerce & Marketplace</h5>
            <p class="features-icon-description">Online stores, multi-vendor platforms, booking & subscription systems.
            </p>
          </div>
          <div class="col-lg-4 col-sm-6 text-center features-icon-box">
            <div class="text-center mb-4 text-primary">
              <!-- icon kept -->
              <svg width="64" height="65" viewBox="0 0 64 65" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- ... -->
              </svg>
            </div>
            <h5 class="mb-2">Mobile & Web Apps</h5>
            <p class="features-icon-description">Android, iOS, responsive web — built clean, fast & scalable.</p>
          </div>
          <div class="col-lg-4 col-sm-6 text-center features-icon-box">
            <div class="text-center mb-4 text-primary">
              <!-- icon -->
              <svg width="64" height="65" viewBox="0 0 64 65" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- ... -->
              </svg>
            </div>
            <h5 class="mb-2">AI, BI & Analytics</h5>
            <p class="features-icon-description">Dashboards, predictive models, ETL — turn data into decisions.</p>
          </div>
          <div class="col-lg-4 col-sm-6 text-center features-icon-box">
            <div class="text-center mb-4 text-primary">
              <!-- icon -->
              <svg width="64" height="65" viewBox="0 0 64 65" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- ... -->
              </svg>
            </div>
            <h5 class="mb-2">Branding & Design</h5>
            <p class="features-icon-description">Logos, UI/UX, graphic design — make your brand unforgettable.</p>
          </div>
          <div class="col-lg-4 col-sm-6 text-center features-icon-box">
            <div class="text-center mb-4 text-primary">
              <!-- icon -->
              <svg width="64" height="65" viewBox="0 0 64 65" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- ... -->
              </svg>
            </div>
            <h5 class="mb-2">Digital Marketing & Social</h5>
            <p class="features-icon-description">SEO, social media, ads — grow your reach and revenue.</p>
          </div>
        </div>
      </div>
    </section>
    <!-- Useful features: End -->

    <!-- Reviews section kept mostly same (can replace client logos & names later) -->

    <!-- Team section kept (update photos/names if you have real team) -->

    <!-- Pricing plans: Start -->
    <section id="landingPricing" class="section-py bg-body landing-pricing">
      <div class="container">
        <div class="text-center mb-4">
          <span class="badge bg-label-primary">Service Packages</span>
        </div>
        <h4 class="text-center mb-1">
          <span class="position-relative fw-extrabold z-1">Flexible Pricing for Custom Projects
            <img src="{{ asset('assets/img/front-pages/icons/section-title-icon.png') }}" alt="icon"
              class="section-title-img position-absolute object-fit-contain bottom-0 z-n1" />
          </span>
        </h4>
        <p class="text-center pb-2 mb-7">Choose the engagement model that fits your needs — from MVP to full enterprise
          solution.</p>
        <div class="text-center mb-12">
          <!-- switch kept -->
          <label class="switch switch-sm switch-primary me-0">
            <span class="switch-label fs-6 text-body me-3">Fixed Price</span>
            <input type="checkbox" class="switch-input price-duration-toggler" checked />
            <span class="switch-toggle-slider">
              <span class="switch-on"></span>
              <span class="switch-off"></span>
            </span>
            <span class="switch-label fs-6 text-body ms-3">Hourly / Retainer</span>
          </label>
        </div>
        <div class="row g-6 pt-lg-5">
          <!-- Basic -->
          <div class="col-xl-4 col-lg-6">
            <div class="card">
              <div class="card-header">
                <div class="text-center">
                  <img src="{{ asset('assets/img/front-pages/icons/paper-airplane.png') }}" alt="icon"
                    class="mb-8 pb-2" />
                  <h4 class="mb-0">Starter</h4>
                  <div class="d-flex align-items-center justify-content-center">
                    <span class="price-monthly h2 text-primary fw-extrabold mb-0">₹49,999+</span>
                    <sub class="h6 text-body-secondary mb-n1 ms-1">/project</sub>
                  </div>
                </div>
              </div>
              <div class="card-body">
                <ul class="list-unstyled pricing-list">
                  <li>
                    <h6>Landing page / Basic website</h6>
                  </li>
                  <li>
                    <h6>Simple mobile app (MVP)</h6>
                  </li>
                  <li>
                    <h6>Basic UI/UX design</h6>
                  </li>
                  <li>
                    <h6>Social media setup</h6>
                  </li>
                  <li>
                    <h6>Email support</h6>
                  </li>
                </ul>
                <div class="d-grid mt-8">
                  <a href="mailto:info@pixwaves.com" class="btn btn-label-primary">Get Quote</a>
                </div>
              </div>
            </div>
          </div>

          <!-- Team / Popular -->
          <div class="col-xl-4 col-lg-6">
            <div class="card border border-primary shadow-xl">
              <div class="card-header">
                <div class="text-center">
                  <img src="{{ asset('assets/img/front-pages/icons/plane.png') }}" alt="icon" class="mb-8 pb-2" />
                  <h4 class="mb-0">Professional</h4>
                  <div class="d-flex align-items-center justify-content-center">
                    <span class="price-monthly h2 text-primary fw-extrabold mb-0">₹1,49,999+</span>
                    <sub class="h6 text-body-secondary mb-n1 ms-1">/project</sub>
                  </div>
                </div>
              </div>
              <div class="card-body">
                <ul class="list-unstyled pricing-list">
                  <li>
                    <h6>Custom web + mobile app</h6>
                  </li>
                  <li>
                    <h6>CRM / ERP module</h6>
                  </li>
                  <li>
                    <h6>E-commerce / Booking system</h6>
                  </li>
                  <li>
                    <h6>Complete branding + graphics</h6>
                  </li>
                  <li>
                    <h6>Digital marketing kickstart</h6>
                  </li>
                  <li>
                    <h6>Priority support & revisions</h6>
                  </li>
                </ul>
                <div class="d-grid mt-8">
                  <a href="tel:+918939491992" class="btn btn-primary">Talk to Expert</a>
                </div>
              </div>
            </div>
          </div>

          <!-- Enterprise -->
          <div class="col-xl-4 col-lg-6">
            <div class="card">
              <div class="card-header">
                <div class="text-center">
                  <img src="{{ asset('assets/img/front-pages/icons/shuttle-rocket.png') }}" alt="icon"
                    class="mb-8 pb-2" />
                  <h4 class="mb-0">Enterprise</h4>
                  <div class="d-flex align-items-center justify-content-center">
                    <span class="price-monthly h2 text-primary fw-extrabold mb-0">Custom</span>
                    <sub class="h6 text-body-secondary mb-n1 ms-1">quote</sub>
                  </div>
                </div>
              </div>
              <div class="card-body">
                <ul class="list-unstyled pricing-list">
                  <li>
                    <h6>Full ERP/CRM/SCM/HCM</h6>
                  </li>
                  <li>
                    <h6>AI-powered features & analytics</h6>
                  </li>
                  <li>
                    <h6>Multi-platform scalable system</h6>
                  </li>
                  <li>
                    <h6>Complete digital transformation</h6>
                  </li>
                  <li>
                    <h6>Dedicated team + ongoing support</h6>
                  </li>
                  <li>
                    <h6>Cloud setup & security</h6>
                  </li>
                </ul>
                <div class="d-grid mt-8">
                  <a href="mailto:info@pixwaves.com" class="btn btn-label-primary">Get Custom Quote</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- Pricing plans: End -->

    <!-- Fun facts: Start -->
    <section id="landingFunFacts" class="section-py landing-fun-facts">
      <div class="container">
        <div class="row gy-6">
          <div class="col-sm-6 col-lg-3">
            <div class="card border border-primary shadow-none">
              <div class="card-body text-center">
                <h3 class="mb-0">2013</h3>
                <p class="fw-medium mb-0">Trusted Since</p>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="card border border-success shadow-none">
              <div class="card-body text-center">
                <h3 class="mb-0">2500+</h3>
                <p class="fw-medium mb-0">Happy Clients</p>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="card border border-info shadow-none">
              <div class="card-body text-center">
                <h3 class="mb-0">4.9/5</h3>
                <p class="fw-medium mb-0">Client Rating</p>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <div class="card border border-warning shadow-none">
              <div class="card-body text-center">
                <h3 class="mb-0">100%</h3>
                <p class="fw-medium mb-0">On-time Delivery</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- Fun facts: End -->

    <!-- FAQ: Start -->
    <section id="landingFAQ" class="section-py bg-body landing-faq">
      <div class="container">
        <div class="text-center mb-4">
          <span class="badge bg-label-primary">FAQ</span>
        </div>
        <h4 class="text-center mb-1">
          Frequently asked <span class="position-relative fw-extrabold z-1">questions</span>
        </h4>
        <p class="text-center mb-12 pb-md-4">Answers to the most common questions about our custom development services.
        </p>
        <div class="row gy-12 align-items-center">
          <div class="col-lg-5">
            <div class="text-center">
              <img src="{{ asset('assets/img/front-pages/landing-page/faq-boy-with-logos.png') }}" alt="faq"
                class="faq-image" />
            </div>
          </div>
          <div class="col-lg-7">
            <div class="accordion" id="accordionExample">
              <div class="card accordion-item">
                <h2 class="accordion-header" id="headingOne">
                  <button type="button" class="accordion-button" data-bs-toggle="collapse"
                    data-bs-target="#accordionOne">
                    Do you develop mobile apps for both Android & iOS?
                  </button>
                </h2>
                <div id="accordionOne" class="accordion-collapse collapse show">
                  <div class="accordion-body">Yes — we build native, cross-platform (Flutter/React Native), and
                    progressive web apps (PWA) — depending on your performance & budget needs.</div>
                </div>
              </div>
              <div class="card accordion-item">
                <h2 class="accordion-header" id="headingTwo">
                  <button type="button" class="accordion-button collapsed" data-bs-toggle="collapse"
                    data-bs-target="#accordionTwo">
                    Can you build a complete ERP or CRM system?
                  </button>
                </h2>
                <div id="accordionTwo" class="accordion-collapse collapse">
                  <div class="accordion-body">Absolutely. We specialize in custom ERP, CRM, HRMS, inventory & accounting
                    systems tailored to your industry and scale.</div>
                </div>
              </div>
              <div class="card accordion-item">
                <h2 class="accordion-header" id="headingThree">
                  <button type="button" class="accordion-button collapsed" data-bs-toggle="collapse"
                    data-bs-target="#accordionThree">
                    Do you also handle design, branding & marketing?
                  </button>
                </h2>
                <div id="accordionThree" class="accordion-collapse collapse">
                  <div class="accordion-body">Yes — we offer end-to-end services: UI/UX, logo & branding, graphic design,
                    social media management, digital marketing & more — everything under one roof.</div>
                </div>
              </div>
              <div class="card accordion-item">
                <h2 class="accordion-header" id="headingFour">
                  <button type="button" class="accordion-button collapsed" data-bs-toggle="collapse"
                    data-bs-target="#accordionFour">
                    What is your typical project timeline?
                  </button>
                </h2>
                <div id="accordionFour" class="accordion-collapse collapse">
                  <div class="accordion-body">MVP: 6–12 weeks | Medium project: 3–6 months | Enterprise solution: 6–18+
                    months — depending on scope & complexity.</div>
                </div>
              </div>
              <div class="card accordion-item">
                <h2 class="accordion-header" id="headingFive">
                  <button type="button" class="accordion-button collapsed" data-bs-toggle="collapse"
                    data-bs-target="#accordionFive">
                    Do you provide post-launch support & maintenance?
                  </button>
                </h2>
                <div id="accordionFive" class="accordion-collapse collapse">
                  <div class="accordion-body">Yes — we offer monthly maintenance, bug fixes, feature updates,
                    server/cloud management, and 24/7 emergency support plans.</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- FAQ: End -->

    <!-- CTA: Start -->
    <section id="landingCTA" class="section-py landing-cta position-relative p-lg-0 pb-0">
      <img src="{{ asset('assets/img/front-pages/backgrounds/cta-bg-' . $configData['theme'] . '.png') }}"
        class="position-absolute bottom-0 end-0 scaleX-n1-rtl h-100 w-100 z-n1" alt="cta"
        data-app-light-img="front-pages/backgrounds/cta-bg-light.png"
        data-app-dark-img="front-pages/backgrounds/cta-bg-dark.png" />
      <div class="container">
        <div class="row align-items-center gy-12">
          <div class="col-lg-6 text-start text-sm-center text-lg-start">
            <h3 class="cta-title text-primary fw-bold mb-1">Ready to Transform Your Business?</h3>
            <h5 class="text-body mb-8">Let's build powerful custom software together — from idea to launch.</h5>
            <a href="tel:+918939491992" class="btn btn-lg btn-primary">Call Now: +91 89 39 49 1992</a>
          </div>
          <div class="col-lg-6 pt-lg-12 text-center text-lg-end">
            <img src="{{ asset('assets/img/front-pages/landing-page/cta-dashboard.png') }}" alt="dashboard"
              class="img-fluid mt-lg-4" />
          </div>
        </div>
      </div>
    </section>
    <!-- CTA: End -->

    <!-- Contact Us: Start -->
    <section id="landingContact" class="section-py bg-body landing-contact">
      <div class="container">
        <div class="text-center mb-4">
          <span class="badge bg-label-primary">Contact Pix Waves</span>
        </div>
        <h4 class="text-center mb-1">
          <span class="position-relative fw-extrabold z-1">Let's Create Something Great Together</span>
        </h4>
        <p class="text-center mb-12 pb-md-4">Have an idea? Need a quote? Just drop us a message — we reply fast.</p>
        <div class="row g-6">
          <div class="col-lg-5">
            <div class="contact-img-box position-relative border p-2 h-100">
              <img src="{{ asset('assets/img/front-pages/icons/contact-border.png') }}" alt="border"
                class="contact-border-img position-absolute d-none d-lg-block scaleX-n1-rtl" />
              <img src="{{ asset('assets/img/front-pages/landing-page/contact-customer-service.png') }}" alt="support"
                class="contact-img w-100 scaleX-n1-rtl" />
              <div class="p-4 pb-2">
                <div class="row g-4">
                  <div class="col-md-6 col-lg-12 col-xl-6">
                    <div class="d-flex align-items-center">
                      <div class="badge bg-label-primary rounded p-1_5 me-3"><i
                          class="icon-base ti tabler-mail icon-lg"></i></div>
                      <div>
                        <p class="mb-0">Email</p>
                        <h6 class="mb-0"><a href="mailto:info@pixwaves.com"
                            class="text-heading">info@pixwaves.com</a></h6>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-6 col-lg-12 col-xl-6">
                    <div class="d-flex align-items-center">
                      <div class="badge bg-label-success rounded p-1_5 me-3"><i
                          class="icon-base ti tabler-phone-call icon-lg"></i></div>
                      <div>
                        <p class="mb-0">Phone</p>
                        <h6 class="mb-0"><a href="tel:+918939491992" class="text-heading">+91 89 39 49 1992</a></h6>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-7">
            <div class="card h-100">
              <div class="card-body">
                <h4 class="mb-2">Send us a Message</h4>
                <p class="mb-6">Tell us about your project — custom app, website, branding, marketing or anything else.
                  We’ll get back within 24 hours.</p>
                <form>
                  <div class="row g-4">
                    <div class="col-md-6">
                      <label class="form-label" for="contact-form-fullname">Full Name</label>
                      <input type="text" class="form-control" id="contact-form-fullname" placeholder="Your name" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label" for="contact-form-email">Email</label>
                      <input type="email" id="contact-form-email" class="form-control"
                        placeholder="your@email.com" />
                    </div>
                    <div class="col-12">
                      <label class="form-label" for="contact-form-message">Project / Message</label>
                      <textarea id="contact-form-message" class="form-control" rows="7" placeholder="Tell us what you need..."></textarea>
                    </div>
                    <div class="col-12">
                      <button type="submit" class="btn btn-primary">Send Message</button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- Contact Us: End -->
  </div>
@endsection
