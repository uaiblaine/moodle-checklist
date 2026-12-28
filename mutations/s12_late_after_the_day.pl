my $old = <<'OLD';
$this->duetime + DAYSECS <= time()
OLD
chop $old;
my $new = <<'NEW';
$this->duetime <= time()
NEW
chop $new;
s/\Q$old\E/$new/ or die "S12 did not match";
