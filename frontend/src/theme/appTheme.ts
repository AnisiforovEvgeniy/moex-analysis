import type { ThemeConfig } from 'antd'

export const appTheme: ThemeConfig = {
  token: {
    colorPrimary: '#08796d',
    colorText: '#183138',
    colorTextSecondary: '#546a70',
    colorBorder: '#cbdadb',
    borderRadius: 9,
    controlHeight: 40,
    fontFamily: 'system-ui, sans-serif',
  },
  components: {
    Select: {
      optionActiveBg: '#f0f6f5',
      optionSelectedBg: '#dff3ed',
      optionSelectedColor: '#0b6055',
    },
    Table: {
      headerBg: '#eff5f5',
      headerColor: '#314b50',
      headerSplitColor: 'transparent',
      headerBorderRadius: 0,
      headerSortActiveBg: '#e1eeec',
      headerSortHoverBg: '#e6efee',
      bodySortBg: '#f7fbfa',
      rowHoverBg: '#f0f8f6',
      borderColor: '#e5eded',
      cellPaddingBlock: 12,
      cellPaddingInline: 16,
    },
  },
}
