my $old = <<'OLD';
'donepercent' => $total ? intdiv($done * 100, $total) : 0,
OLD
chop $old;
my $new = <<'NEW';
'donepercent' => $total ? (int)round($done * 100 / $total) : 0,
NEW
chop $new;
s/\Q$old\E/$new/ or die "S09 did not match";
