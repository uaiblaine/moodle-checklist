my $old = <<'OLD';
 + ($this->useritems ?: []);
OLD
chop $old;
my $new = <<'NEW';
;
NEW
chop $new;
s/\Q$old\E/$new/ or die "W09 did not match";
