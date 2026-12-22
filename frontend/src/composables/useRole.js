import { useSession } from './useSession'

/**
 * Peran tampilan = peran akun (customer, freelancer, atau admin). Setiap akun hanya memakai
 * fitur perannya sendiri, jadi tidak ada lagi pergantian mode.
 */
export function useRole() {
  return useSession().accountRole
}
