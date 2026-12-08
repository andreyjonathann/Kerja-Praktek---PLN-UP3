import React, { createContext, useContext, useState, useEffect } from 'react'
import api from '@/services/api'

const AuthContext = createContext(null)

export const ROLES = {
  ADMIN: 'admin',
  MANAGER: 'manager',
  PIC_PENGADAAN: 'pic_pengadaan',
  PIC_ASET: 'pic_aset',
  PIC_JARINGAN: 'pic_jaringan',
  PIC_TE: 'pic_transaksi_energi',
  PIC_NIAGA: 'pic_niaga',
  PIC_PEMASARAN: 'pic_pemasaran',
  PIC_KEUANGAN: 'pic_keuangan',
  PIC_K3: 'pic_k3',
}

export function AuthProvider({ children }) {
  const [user, setUser]       = useState(null)
  const [loading, setLoading] = useState(true)

  // On mount — restore session from localStorage
  useEffect(() => {
    const stored = localStorage.getItem('sigap_user')
    const token  = localStorage.getItem('sigap_token')
    if (stored && token) {
      setUser(JSON.parse(stored))
    }
    setLoading(false)
  }, [])

  const login = async (email, password) => {
    try {
      const res  = await api.post('/auth/login', { username: email, password })
      const { token, user: userData } = res.data
      localStorage.setItem('sigap_token', token)
      localStorage.setItem('sigap_user', JSON.stringify(userData))
      setUser(userData)
      return { success: true }
    } catch (err) {
      const message = err.response?.data?.message || 'Login gagal. Periksa kredensial Anda.'
      return { success: false, message }
    }
  }

  const sendOtp = async (email, action) => {
    try {
      const res = await api.post('/auth/send-otp', { email, action })
      return { 
        success: true, 
        message: res.data?.message || 'Kode OTP berhasil dikirim ke email Anda.'
      }
    } catch (err) {
      const message = err.response?.data?.message || Object.values(err.response?.data?.errors || {})?.[0]?.[0] || 'Gagal mengirim kode OTP. Silakan coba lagi.'
      return { success: false, message }
    }
  }

  const registerUser = async (data) => {
    try {
      const res = await api.post('/auth/register', data)
      const { token, user: userData, message } = res.data
      if (token && userData) {
        localStorage.setItem('sigap_token', token)
        localStorage.setItem('sigap_user', JSON.stringify(userData))
        setUser(userData)
      }
      return { success: true, message: message || 'Pendaftaran akun berhasil.' }
    } catch (err) {
      const message = err.response?.data?.message || Object.values(err.response?.data?.errors || {})?.[0]?.[0] || 'Pendaftaran gagal. Silakan periksa data Anda.'
      return { success: false, message }
    }
  }

  const resetPassword = async (data) => {
    try {
      const res = await api.post('/auth/forgot-password', data)
      return { success: true, message: res.data?.message || 'Kata sandi berhasil diperbarui.' }
    } catch (err) {
      const message = err.response?.data?.message || Object.values(err.response?.data?.errors || {})?.[0]?.[0] || 'Gagal memperbarui kata sandi. Pastikan email terdaftar.'
      return { success: false, message }
    }
  }

  const logout = () => {
    localStorage.removeItem('sigap_token')
    localStorage.removeItem('sigap_user')
    setUser(null)
  }

  const isAdmin   = user?.role === ROLES.ADMIN
  const isManager = user?.role === ROLES.MANAGER
  const isAdminK3 = user?.role === ROLES.PIC_K3 || user?.role === ROLES.ADMIN
  const isPic     = user?.role?.startsWith('pic_')
  const isViewer  = !!user

  return (
    <AuthContext.Provider value={{ user, loading, login, sendOtp, registerUser, resetPassword, logout, isAdmin, isManager, isAdminK3, isPic, isViewer }}>
      {children}
    </AuthContext.Provider>
  )
}

export const useAuth = () => {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth must be used inside AuthProvider')
  return ctx
}
