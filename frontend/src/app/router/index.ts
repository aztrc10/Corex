import { createRouter, createWebHistory } from 'vue-router';

import { authGuard } from '@/app/router/guards';
import AuthLayout from '@/app/layouts/AuthLayout.vue';
import AppLayout from '@/app/layouts/AppLayout.vue';
import FocusLayout from '@/app/layouts/FocusLayout.vue';

const routes = [
  {
    path: '/',
    name: 'landing',
    component: () => import('@/features/landing/pages/LandingPage.vue'),
  },
  {
    // Public to guests and signed-in users alike.
    path: '/privacidad',
    name: 'privacy',
    meta: { legal: true },
    component: () => import('@/features/legal/pages/PrivacyPage.vue'),
  },
  {
    path: '/terminos',
    name: 'terms',
    meta: { legal: true },
    component: () => import('@/features/legal/pages/TermsPage.vue'),
  },
  {
    // `authPanel` puts the brand panel beside the screen; screens without it are single-column.
    // Email links (verify, reset) are not `guestOnly`: they must work in a browser with a session open.
    path: '/auth',
    component: AuthLayout,
    children: [
      {
        path: 'login',
        name: 'login',
        meta: { guestOnly: true, authPanel: 'login' },
        component: () => import('@/features/auth/pages/LoginPage.vue'),
      },
      {
        path: 'register',
        name: 'register',
        meta: { guestOnly: true, authPanel: 'register' },
        component: () => import('@/features/auth/pages/RegisterPage.vue'),
      },
      {
        path: 'register/sent',
        name: 'register-sent',
        meta: { guestOnly: true },
        props: { kind: 'verify' },
        component: () => import('@/features/auth/pages/CheckEmailPage.vue'),
      },
      {
        path: 'forgot-password',
        name: 'forgot-password',
        meta: { guestOnly: true, authPanel: 'recovery' },
        component: () => import('@/features/auth/pages/ForgotPasswordPage.vue'),
      },
      {
        path: 'forgot-password/sent',
        name: 'forgot-password-sent',
        meta: { guestOnly: true },
        props: { kind: 'reset' },
        component: () => import('@/features/auth/pages/CheckEmailPage.vue'),
      },
      {
        path: 'reset-password',
        name: 'reset-password',
        component: () => import('@/features/auth/pages/ResetPasswordPage.vue'),
      },
      {
        path: 'verify-email',
        name: 'verify-email',
        component: () => import('@/features/auth/pages/VerifyEmailPage.vue'),
      },
    ],
  },
  {
    // First-run setup: outside AppLayout, so neither the navigation nor the tour sits on top of it.
    path: '/app/setup',
    component: FocusLayout,
    meta: { requiresAuth: true, role: 'user' },
    children: [
      {
        path: '',
        name: 'practice.setup',
        component: () => import('@/features/practice/pages/PracticeSetupPage.vue'),
      },
    ],
  },
  {
    path: '/app',
    component: AppLayout,
    meta: { requiresAuth: true, role: 'user' },
    children: [
      {
        path: '',
        name: 'dashboard',
        component: () => import('@/features/user/pages/DashboardPage.vue'),
      },
      {
        path: 'patterns',
        name: 'patterns',
        component: () => import('@/features/patterns/pages/PatternIndexPage.vue'),
      },
      {
        path: 'patterns/:pattern',
        name: 'patterns.show',
        props: true,
        component: () => import('@/features/patterns/pages/PatternShowPage.vue'),
      },
      {
        path: 'patterns/:pattern/progress',
        name: 'patterns.progress',
        props: true,
        component: () => import('@/features/patterns/pages/PatternProgressPage.vue'),
      },
      {
        path: 'problems',
        name: 'problems',
        component: () => import('@/features/problems/pages/ProblemIndexPage.vue'),
      },
      {
        path: 'problems/:problem',
        name: 'problems.show',
        props: true,
        component: () => import('@/features/problems/pages/ProblemShowPage.vue'),
      },
      {
        path: 'roadmap',
        name: 'roadmap',
        component: () => import('@/features/roadmap/pages/RoadmapPage.vue'),
      },
      {
        path: 'schedule',
        name: 'schedule',
        component: () => import('@/features/schedule/pages/SchedulePage.vue'),
      },
      {
        path: 'review',
        name: 'review',
        component: () => import('@/features/review/pages/ReviewQueuePage.vue'),
      },
      {
        path: 'reports',
        name: 'reports',
        component: () => import('@/features/reports/pages/ReportHistoryPage.vue'),
      },
      {
        path: 'reports/new',
        name: 'reports.create',
        component: () => import('@/features/reports/pages/ReportCreatePage.vue'),
      },
      {
        path: 'reports/:report',
        name: 'reports.show',
        props: true,
        component: () => import('@/features/reports/pages/ReportDetailPage.vue'),
      },
      {
        path: 'account',
        name: 'account',
        component: () => import('@/features/auth/pages/AccountPage.vue'),
      },
    ],
  },
  {
    path: '/admin',
    component: AppLayout,
    meta: { requiresAuth: true, role: 'admin' },
    children: [
      {
        path: '',
        name: 'admin.dashboard',
        component: () => import('@/features/admin/pages/AdminDashboardPage.vue'),
      },
      {
        path: 'patterns',
        name: 'admin.patterns',
        component: () => import('@/features/admin/pages/AdminPatternsPage.vue'),
      },
      {
        path: 'problems',
        name: 'admin.problems',
        component: () => import('@/features/admin/pages/AdminProblemsPage.vue'),
      },
      {
        path: 'candidates',
        name: 'admin.candidates',
        component: () => import('@/features/admin/pages/AdminProblemCandidatesPage.vue'),
      },
      {
        path: 'patterns/:pattern/problems',
        name: 'admin.pattern.problems',
        props: true,
        component: () => import('@/features/admin/pages/AdminPatternProblemsPage.vue'),
      },
      {
        path: 'patterns/:pattern/prerequisites',
        name: 'admin.pattern.prerequisites',
        props: true,
        component: () => import('@/features/admin/pages/AdminPatternPrerequisitesPage.vue'),
      },
      {
        path: 'account',
        name: 'admin.account',
        component: () => import('@/features/auth/pages/AccountPage.vue'),
      },
    ],
  },
  { path: '/:pathMatch(.*)*', redirect: { name: 'login' } },
];

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior(to, from, savedPosition) {
    // Landing restores anchors and history after its content and fonts are ready.
    if (to.name === 'landing') return false;
    if (savedPosition) return savedPosition;
    if (from.name === 'landing' || to.meta.legal) return { top: 0 };
    return false;
  },
});

router.beforeEach(authGuard);

export default router;
