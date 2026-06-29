import { Routes } from '@angular/router';
import { Cadastro } from './features/auth/cadastro/cadastro';
import { Economias } from './features/economias/economias';
import { Home } from './features/dashboard/home/home';
import { Login } from './features/auth/login/login';
import { authGuard } from './core/auth/auth.guard';

export const routes: Routes = [
  { path: '', component: Login },
  { path: 'cadastro', component: Cadastro },
  { path: 'perfil', component: Home, canActivate: [authGuard] },
  { path: 'home', component: Home, canActivate: [authGuard] },
  { path: 'movimentacoes', component: Home, canActivate: [authGuard] },
  { path: 'economias', component: Economias, canActivate: [authGuard] },
  { path: '**', redirectTo: '' },
];

