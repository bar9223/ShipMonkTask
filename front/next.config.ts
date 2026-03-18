import type { NextConfig } from 'next';

const nextConfig: NextConfig = {
  async redirects() {
    return [
      {
        source: '/',
        destination: '/lists',
        permanent: false,
      },
    ];
  },
};

export default nextConfig;
