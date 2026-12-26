<script setup>
import { ref } from "vue"
import axios from "axios"
import { Head, useForm } from "@inertiajs/vue3"
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"
import PageHeader from "@/Components/ui/page/PageHeader.vue"
import Card from "@/Components/ui/card/Card.vue"
import CardContent from "@/Components/ui/card/CardContent.vue"
import CardHeader from "@/Components/ui/card/CardHeader.vue"
import CardTitle from "@/Components/ui/card/CardTitle.vue"
import Button from "@/Components/ui/button/Button.vue"
import Input from "@/Components/ui/input/Input.vue"
import Textarea from "@/Components/ui/textarea/Textarea.vue"
import Select from "@/Components/ui/select/Select.vue"

defineProps({
    templates: { type: Object, default: () => ({}) },
})

const form = useForm({
    type: "",
    date: "",
    time: "",
    location: "",
    speaker: "",
    bank_account: "",
    cattle_price: "",
    goat_price: "",
    deadline: "",
    period: "",
    pengumuman: "",
})

const generatedMessage = ref("")
const isGenerating = ref(false)
const errorMessage = ref("")
const copied = ref(false)

const submit = async () => {
    if (!form.type) {
        errorMessage.value = "Pilih jenis pesan terlebih dahulu."
        return
    }
    errorMessage.value = ""
    copied.value = false
    isGenerating.value = true
    try {
        const { data } = await axios.post(route("notifications.generate"), form.data())
        generatedMessage.value = data?.message ?? ""
    } catch (err) {
        errorMessage.value = err?.response?.data?.message || "Gagal membuat pesan. Periksa isian Anda lalu coba lagi."
    } finally {
        isGenerating.value = false
    }
}

const copyMessage = async () => {
    if (!generatedMessage.value) return
    try {
        await navigator.clipboard.writeText(generatedMessage.value)
        copied.value = true
    } catch {
        const el = document.createElement("textarea")
        el.value = generatedMessage.value
        document.body.appendChild(el)
        el.select()
        document.execCommand("copy")
        document.body.removeChild(el)
        copied.value = true
    }
    setTimeout(() => { copied.value = false }, 2000)
}
</script>

<template>
    <AuthenticatedLayout title="Pesan Broadcast">
        <Head title="Pesan Broadcast" />

        <div class="space-y-6">
            <PageHeader
                title="Pesan Broadcast"
                description="Buat draf pesan WhatsApp siap kirim untuk kajian, Jumat, donasi, qurban, zakat, atau pengumuman penting."
            />

            <div class="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Buat Pesan Siap Kirim</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form @submit.prevent="submit" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium mb-1">Jenis Pesan</label>
                                <Select v-model="form.type" required>
                                    <option value="">Pilih Jenis Pesan</option>
                                    <option value="kajian">Kajian Rutin</option>
                                    <option value="jumat">Shalat Jumat</option>
                                    <option value="donasi">Donasi Masjid</option>
                                    <option value="qurban">Qurban</option>
                                    <option value="zakat">Zakat</option>
                                    <option value="emergency">Pengumuman Darurat</option>
                                </Select>
                            </div>

                            <div v-if="form.type === 'kajian'" class="space-y-3">
                                <div>
                                    <label class="block text-sm font-medium mb-1">Tanggal</label>
                                    <Input v-model="form.date" type="date" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1">Waktu</label>
                                    <Input v-model="form.time" type="text" placeholder="Contoh: Ba'da Maghrib / 19:00 WIB" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1">Tempat</label>
                                    <Input v-model="form.location" type="text" placeholder="Ruang Utama Masjid" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1">Ustadz / Pemateri</label>
                                    <Input v-model="form.speaker" type="text" placeholder="Ustadz Ahmad" />
                                </div>
                            </div>

                            <div v-if="form.type === 'donasi'">
                                <label class="block text-sm font-medium mb-1">Rekening Bank</label>
                                <Input v-model="form.bank_account" type="text" placeholder="BSI 1234-5678-90 a.n. DKM Masjid" />
                            </div>

                            <div v-if="form.type === 'qurban'" class="space-y-3">
                                <div>
                                    <label class="block text-sm font-medium mb-1">Harga Patungan Sapi</label>
                                    <Input v-model="form.cattle_price" type="text" placeholder="2.500.000" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1">Harga Kambing</label>
                                    <Input v-model="form.goat_price" type="text" placeholder="1.800.000" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1">Batas Pendaftaran</label>
                                    <Input v-model="form.deadline" type="text" placeholder="Contoh: 30 Juni 2026" />
                                </div>
                            </div>

                            <div v-if="form.type === 'zakat'" class="space-y-3">
                                <div>
                                    <label class="block text-sm font-medium mb-1">Periode Zakat</label>
                                    <Input v-model="form.period" type="text" placeholder="10-15 Ramadan 1447 H" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1">Lokasi Posko</label>
                                    <Input v-model="form.location" type="text" placeholder="Serambi Masjid" />
                                </div>
                            </div>

                            <div v-if="form.type === 'emergency'">
                                <label class="block text-sm font-medium mb-1">Isi Pengumuman</label>
                                <Textarea v-model="form.pengumuman" :rows="4" placeholder="Tulis pengumuman singkat yang perlu segera diketahui jamaah..." />
                            </div>

                            <p v-if="errorMessage" class="text-sm text-rose-600">{{ errorMessage }}</p>

                            <Button type="submit" :disabled="isGenerating || !form.type">
                                {{ isGenerating ? "Membuat pesan..." : "Buat Pesan" }}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Pesan Siap Salin</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div v-if="generatedMessage" class="space-y-3">
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm whitespace-pre-wrap dark:border-slate-700 dark:bg-slate-800/60">
                                {{ generatedMessage }}
                            </div>
                            <Button type="button" @click="copyMessage">
                                {{ copied ? "Tersalin!" : "Salin ke Clipboard" }}
                            </Button>
                        </div>
                        <p v-else class="text-sm text-slate-500 dark:text-slate-400">
                            Pilih jenis pesan di sebelah kiri, lengkapi detailnya, lalu tekan <strong>Buat Pesan</strong>. Hasilnya siap disalin ke WhatsApp.
                        </p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
